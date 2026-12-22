<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Relay\Sites\NorthCarolinaCourage as CourageSite;

final class Courage extends Dapi
{
    /**
     * The slug of the site the articles belong to.
     */
    protected function site(): string
    {
        return CourageSite::slug();
    }

    /**
     * The host of the public website.
     */
    protected function host(): string
    {
        return 'www.nccourage.com';
    }

    /**
     * The author to use when an article doesn't name one.
     */
    protected function defaultAuthor(): string
    {
        return 'NC Courage';
    }
}
