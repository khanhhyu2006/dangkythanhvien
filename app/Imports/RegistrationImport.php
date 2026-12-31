<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

class RegistrationImport implements ToArray
{
    /**
     * @param  array<int, array<int, mixed>>  $array
     */
    public function array(array $array): void
    {
        // Handled via Excel::toArray()
    }
}
