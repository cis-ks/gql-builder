<?php

namespace Cis\GqlBuilder\Exceptions;

use RuntimeException;

/**
 * Thrown when a query is rendered without any selection.
 */
class EmptySelectionSetException extends RuntimeException
{
}
