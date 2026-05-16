<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exchange\AMQPExchangeType;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Support\Facades\Log;

/**
 * Artisan command to consume user.created events from RabbitMQ.
 *
 * Usage: php artisan rabbitmq:consume-users
 *
 * This command runs indefinitely, listening to the "users" exchange
 * with routing key "user.created" and processing incoming events.
 */
class ConsumeUserEvents extends Command
{
    protected $signature   = 'rabbitmq:consume-users';
    protected $description = 'Consume user.created events from RabbitMQ (users exchange)';

    public function handle(): void
    {
        $this->info('[Orders Service] Starting consumer for user.created events...');
        $this->info('Press CTRL+C to stop.');

        $connection = new AMQPStreamConnection(
            config('rabbitmq.host'),
            config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
            config('rabbitmq.vhost'),
        );

        $channel = $connection->channel();

        // Declare the "users" exchange
        $channel->exchange_declare('users', AMQPExchangeType::TOPIC, false, true, false);

        // Declare a durable queue for this service
        $channel->queue_declare('orders.user_events', false, true, false, false);

        // Bind the queue to the users exchange with routing key "user.created"
        $channel->queue_bind('orders.user_events', 'users', 'user.created');

        $this->info('[RabbitMQ] Waiting for messages on queue: orders.user_events');

        $callback = function (AMQPMessage $msg) {
            $payload = json_decode($msg->body, true);
            $this->info('[Event Received] ' . json_encode($payload));

            try {
                // Business logic: when a user is created, we can pre-register or log it
                Log::info('[Orders Service] user.created event received', $payload);

                $this->info("[Orders Service] User ID={$payload['user_id']} registered in orders context.");

                // Acknowledge message
                $msg->ack();

            } catch (\Exception $e) {
                $this->error('[Orders Service] Failed to process event: ' . $e->getMessage());
                Log::error('[Orders Service] Failed to process user.created', [
                    'error'   => $e->getMessage(),
                    'payload' => $payload,
                ]);
                // Nack without requeue — sends to DLQ if configured
                $msg->nack(false);
            }
        };

        $channel->basic_qos(null, 1, null); // Fair dispatch
        $channel->basic_consume('orders.user_events', '', false, false, false, false, $callback);

        while ($channel->is_consuming()) {
            $channel->wait();
        }

        $channel->close();
        $connection->close();
    }
}
