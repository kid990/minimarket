<?php

namespace App\Concerns;

/**
 * Allows models whose database columns are in Spanish to accept the English
 * attribute names used by the API and the factories.
 */
trait MapsEnglishAttributes
{
    /**
     * @return array<string, string>
     */
    abstract protected function englishAliases(): array;

    /**
     * Make the English aliases mass assignable as well.
     *
     * @return array<int, string>
     */
    public function getFillable()
    {
        return array_values(array_unique(array_merge(
            parent::getFillable(),
            array_keys($this->englishAliases()),
        )));
    }

    public function setAttribute($key, $value)
    {
        $key = $this->englishAliases()[$key] ?? $key;

        return parent::setAttribute($key, $value);
    }
}
