<?php

namespace Fluffy\Data\Connector;

use DotDi\Interfaces\IDisposable;
use Fluffy\Swoole\Database\RedisCachePool;
use Redis;
use Swoole\Database\RedisPool;

class RedisConnector implements IDisposable
{
    private Redis $redis;

    public function __construct(private RedisPool $pool) {}

    /**
     * 
     * @return Redis 
     */
    function get()
    {
        if (!isset($this->redis)) {
            $this->redis = $this->pool->get();
        }
        return $this->redis;
    }

    function dispose()
    {
        if (isset($this->redis)) {
            // A connection used while Redis was down stays broken for good ("went away" on every
            // later command, even once Redis is back), so it must not go back into the pool.
            if ($this->redis->isConnected()) {
                $this->pool->put($this->redis);
                unset($this->redis);
            } else {
                unset($this->redis);
                if ($this->pool instanceof RedisCachePool) {
                    $this->pool->release();
                } else {
                    $this->pool->put(null); // a plain Swoole pool: frees the slot by reconnecting
                }
            }
        }
    }
}
