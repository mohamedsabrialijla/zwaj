<?php

namespace App\Http\Controllers\Zwaj;

use App\Support\Zwaj\ProfileOptions;
use Illuminate\Http\JsonResponse;

class OptionsController extends ZwajController
{
    public function index(): JsonResponse
    {
        return $this->ok('حقول التطبيق', ProfileOptions::catalog());
    }
}
