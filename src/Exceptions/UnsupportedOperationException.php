<?php

namespace Cis\GqlBuilder\Exceptions;

use RuntimeException;

/**
 * Thrown when an operation is not supported by a specific query part,
 * e.g. arguments on an inline fragment.
 */
class UnsupportedOperationException extends RuntimeException
{
}
