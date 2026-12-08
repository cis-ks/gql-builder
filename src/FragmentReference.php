<?php

namespace Cis\GqlBuilder;

use Cis\GqlBuilder\Exceptions\UnsupportedOperationException;
use Override;

class FragmentReference extends InlineFragment
{
    public function __toString(): string
    {
        return sprintf(
            '...%s',
            $this->name
        );
    }

    #[Override]
    public function setSelectionSet(array $selectionSet = []): Query
    {
        throw new UnsupportedOperationException('SelectionSet is not allowed on a FragmentReference');
    }
}
