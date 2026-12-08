<?php

namespace Cis\GqlBuilder\Parts;

use Cis\GqlBuilder\Interfaces\PaginationArgumentInterface;

class PaginationArgument extends Argument implements PaginationArgumentInterface
{
    public function __construct(
        int|string $limit,
        int|string $offset,
        protected string $paginationKey = 'pagination',
        protected string $offsetKey = 'offset',
        protected string $limitKey = 'limit',
    ) {
        parent::__construct($paginationKey, [
            $this->offsetKey => $offset,
            $this->limitKey => $limit,
        ], true);
    }

    public function setLimit(int|string $limit): void
    {
        $this->value[$this->limitKey] = $limit;
    }

    public function setOffset(int|string $offset): void
    {
        $this->value[$this->offsetKey] = $offset;
    }
}
