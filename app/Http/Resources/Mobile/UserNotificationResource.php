<?php

namespace App\Http\Resources\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserNotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->resource->id,
            'title' => $this->resource->title,
            'body' => $this->resource->body,
            'description' => $this->resource->description,
            'type' => $this->resource->type,
            'isRead' => $this->resource->receipt_id !== null,
            'readAt' => optional($this->resource->receipt_read_at)->toJSON(),
            'expiredAt' => optional($this->resource->expired_at)->toJSON(),
            'createdAt' => optional($this->resource->created_at)->toJSON(),
            'updatedAt' => optional($this->resource->updated_at)->toJSON(),
            'destination' => null,
        ];
    }
}
