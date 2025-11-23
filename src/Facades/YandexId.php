<?php
namespace Tigusigalpa\YandexID\Facades;

use Illuminate\Support\Facades\Facade;

class YandexId extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'yandexid';
    }
}