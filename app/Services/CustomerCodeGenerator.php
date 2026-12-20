<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CustomerCodeGenerator
{
    /**
     * Generate the next unique customer code (e.g. USR-0001).
     */
    public function generate(int $offset = 0): string
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $castType = $isSqlite ? 'INTEGER' : 'UNSIGNED';

        $query = Customer::withTrashed()
            ->selectRaw("MAX(CAST(SUBSTR(customer_code, 5) AS {$castType})) as max_code");

        if (! $isSqlite && DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $maxSequence = (int) $query->value('max_code');

        $nextSequence = $maxSequence + 1 + $offset;

        return sprintf('USR-%04d', $nextSequence);
    }

    /**
     * Create a customer with a generated code inside a transaction with collision retry.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createCustomer(array $attributes, int $maxAttempts = 5): Customer
    {
        $attempt = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($attributes, $attempt): Customer {
                    if (empty($attributes['customer_code'])) {
                        $attributes['customer_code'] = $this->generate($attempt);
                    }

                    return Customer::create($attributes);
                });
            } catch (UniqueConstraintViolationException|QueryException $e) {
                if (! empty($attributes['customer_code']) || ! $this->isDuplicateCodeException($e) || $attempt >= $maxAttempts - 1) {
                    throw $e;
                }

                $attempt++;
            }
        }
    }

    private function isDuplicateCodeException(\Throwable $e): bool
    {
        if ($e instanceof UniqueConstraintViolationException) {
            return true;
        }

        $sqlState = $e->errorInfo[0] ?? $e->getCode();

        return in_array((string) $sqlState, ['23000', '23505'], true);
    }
}
