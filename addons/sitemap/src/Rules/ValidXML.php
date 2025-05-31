<?php

namespace App\Addons\SiteMap\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidXML implements ValidationRule
{
    public function passes($attribute, $value)
    {
        try {
            // Check if the value is a valid XML string
            $xml = simplexml_load_string($value);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function message()
    {
        return 'The :attribute must be a valid XML string.';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->passes($attribute, $value)) {
            $fail($this->message());
        }
    }
}
