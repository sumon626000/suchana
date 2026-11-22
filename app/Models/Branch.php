<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = ['name_bn', 'name_en', 'address', 'phone', 'email', 'image', 'map_url', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    /**
     * Google Maps URL from admin map_url, or search by address.
     */
    public function mapLink(): ?string
    {
        if (filled($this->map_url)) {
            return $this->map_url;
        }

        if (filled($this->address)) {
            return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->address);
        }

        $name = $this->name_en ?: $this->name_bn;
        if (filled($name)) {
            return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', Bangladesh');
        }

        return null;
    }
}
