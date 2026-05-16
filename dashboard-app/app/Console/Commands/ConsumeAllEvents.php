<?php

namespace App\Console\Commands;

use App\Models\EventLog;
use App\Models\UserCache;
use App\Models\OrderCache;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exchange\AMQPExchangeType;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Support\Facades\Log;

/**
 * Artisan command to consume events from both "users" and "orders" exchanges.
 *
 * Usage: php artisan rabbitmq:consume-all
 *
 * Consumes:
 *   - users exchange  -> user.created
 *   - orders exchange -> order.created
 */
class ConsumeAllEvents extends Command
{
    protected $signature   = 'rabbitmq:consume-all';
    protected $description = 'Consume user.created and order.created events from RabbitMQ';

    public function handle(): void
    {
        $this->info('[Dashboard App] Starting event consumer...');
        $this->info('Listening on exchanges: users, orders');
        $this->info('Press CTRL+C to stop.');
        $this->newLine();

        $connection = new AMQPStreamConnection(
            config('rabbitmq.host'),
            config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
            config('rabbitmq.vhost'),
        );

        $channel = $connection->channel();

        // ── Declare exchanges ──────────────────────────────────────────────
        $channel->exchange_declare('users',  AMQPExchangeType::TOPIC, false, true, false);
        $channel->exchange_declare('orders', AMQPExchangeType::TOPIC, false, true, false);

        // ── Declare and bind queues ────────────────────────────────────────
        $channel->queue_declare('dashboard.user_events',  false, true, false, false);
        $channel->queue_declare('dashboard.order_events', false, true, false, false);

        $channel->queue_bind('dashboard.user_events',  'users',  'user.created');
        $channel->queue_bind('dashboard.order_events', 'orders', 'order.created');

        // ── Callback: user.created ─────────────────────────────────────────
        $userCallback = function (AMQPMessage $msg) {
            $payload = json_decode($msg->body, true);
            $this->line('<fg=cyan>[user.created]</> ' . json_encode($payload));

            try {
                // Upsert user into local cache
                UserCache::updateOrCreate(
                    ['remote_id' => $payload['user_id']],
                    [
                        'name'  => $payload['name']  ?? 'N/A',
                        'email' => $payload['email'],
                    ]
                );

                // Log event
                EventLog::create([
                    'event_type'   => 'user.created',
                    'source'       => 'users-exchange',
                    'payload'      => $payload,
                    'processed_at' => now(),
                ]);

                $msg->ack();
                $this->info("[✓] User {$payload['user_id']} cached successfully.");
            } catch (\Exception $e) {
                $this->error('[✗] Failed: ' . $e->getMessage());
                Log::error('[Dashboard] user.created processing failed', [
                    'error'   => $e->getMessage(),
                    'payload' => $payload,
                ]);
                $msg->nack(false);
            }
        };

        // ── Callback: order.created ────────────────────────────────────────
        $orderCallback = function (AMQPMessage $msg) {
            $payload = json_decode($msg->body, true);
            $this->line('<fg=yellow>[order.created]</> ' . json_encode($payload));

            try {
                // Upsert order into local cache
                OrderCache::updateOrCreate(
                    ['remote_id' => $payload['order_id']],
                    [
                        'user_id' => $payload['user_id'],
                        'product' => $payload['product'] ?? 'N/A',
                        'total'   => $payload['total'],
                        'status'  => 'confirmed',
                    ]
                );

                // Log event
                EventLog::create([
                    'event_type'   => 'order.created',
                    'source'       => 'orders-exchange',
                    'payload'      => $payload,
                    'processed_at' => now(),
                ]);

                $msg->ack();
                $this->info("[✓] Order {$payload['order_id']} cached successfully.");
            } catch (\Exception $e) {
                $this->error('[✗] Failed: ' . $e->getMessage());
                Log::error('[Dashboard] order.created processing failed', [
                    'error'   => $e->getMessage(),
                    'payload' => $payload,
                ]);
                $msg->nack(false);
            }
        };

        // ── Register consumers ─────────────────────────────────────────────
        $channel->basic_qos(null, 1, null);
        $channel->basic_consume('dashboard.user_events',  '', false, false, false, false, $userCallback);
        $channel->basic_consume('dashboard.order_events', '', false, false, false, false, $orderCallback);

        $this->info('[RabbitMQ] Waiting for messages...');
        $this->newLine();

        while ($channel->is_consuming()) {
            $channel->wait();
        }

        $channel->close();
        $connection->close();
    }
}
