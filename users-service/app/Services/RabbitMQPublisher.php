<?php

namespace App\Services;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Exchange\AMQPExchangeType;
use Illuminate\Support\Facades\Log;

class RabbitMQPublisher
{
    private AMQPStreamConnection $connection;
    private \PhpAmqpLib\Channel\AMQPChannel $channel;

    public function __construct()
    {
        $this->connection = new AMQPStreamConnection(
            config('rabbitmq.host'),
            config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
            config('rabbitmq.vhost'),
        );
        $this->channel = $this->connection->channel();
    }

    /**
     * Publish a message to an exchange with a routing key.
     */
    public function publish(string $exchange, string $routingKey, array $payload): void
    {
        // Declare the exchange as topic (durable)
        $this->channel->exchange_declare(
            $exchange,
            AMQPExchangeType::TOPIC,
            false,  // passive
            true,   // durable
            false   // auto-delete
        );

        $body = json_encode($payload);
        $message = new AMQPMessage($body, [
            'content_type'  => 'application/json',
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
        ]);

        $this->channel->basic_publish($message, $exchange, $routingKey);

        Log::info("[RabbitMQ] Published to exchange={$exchange} routingKey={$routingKey}", $payload);
    }

    public function __destruct()
    {
        if (isset($this->channel)) {
            $this->channel->close();
        }
        if (isset($this->connection)) {
            $this->connection->close();
        }
    }
}
