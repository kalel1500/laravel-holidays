<?php

declare(strict_types=1);

namespace Thehouseofel\Holidays\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int         $id
 * @property string      $country
 * @property string      $region
 * @property string      $city
 * @property string      $date
 * @property int         $year
 * @property string|null $code
 * @property string      $name
 * @property bool        $moved
 * @property bool        $custom_name
 */
class Holiday extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function getTable(): string
    {
        return config('holidays.database.table', 'holidays');
    }

    public function getConnectionName(): ?string
    {
        return config('holidays.database.connection') ?: parent::getConnectionName();
    }
}
