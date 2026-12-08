<?php

namespace Cis\GqlBuilder\Interfaces;

interface PaginationArgumentInterface
{
    public function setLimit(int|string $limit): void;
    public function setOffset(int|string $offset): void;
}
