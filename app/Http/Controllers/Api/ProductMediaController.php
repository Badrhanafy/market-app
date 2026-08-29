<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductMediaController extends Controller
{
    /**
     * Add media to product
     */
    public function store(Request $request, Product $product)
    {
        // Check ownership
        if ($product->user_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'You are not allowed to modify this product.'
            ], 403);
        }

        $request->validate([
            'media' => 'required|array|min:1|max:8',
            'media.*' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,mp4,mov,webm',
                'max:102400'
            ],
        ]);

        // Current media count
        $currentCount = $product->media()->count();

        // Check total media limit
        if ($currentCount + count($request->file('media')) > 8) {
            return response()->json([
                'status' => false,
                'message' => 'A product can have a maximum of 8 media files.'
            ], 422);
        }

        foreach ($request->file('media') as $file) {

            $mime = $file->getMimeType();

            $type = str_starts_with($mime, 'video/')
                ? 'video'
                : 'image';

            $nextOrder = ($product->media()->max('order') ?? 0) + 1;

            $path = $file->store(
                'products/' . $product->id,
                'public'
            );

            $product->media()->create([
                'type' => $type,
                'path' => $path,
                'order' => $nextOrder,
            ]);
        }

        $product->load([
            'media' => function ($query) {
                $query->orderBy('order');
            }
        ]);

        $media = $product->media->map(function ($item) {

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'type' => $item->type,
                'path' => $item->path,
                'url' => Storage::disk('public')->url($item->path),
                'order' => $item->order,
            ];

        });

        return response()->json([
            'status' => true,
            'message' => 'Media added successfully.',
            'media' => $media
        ], 201);
    }


    /**
     * Delete media
     */
    public function destroy(Request $request, ProductMedia $media)
    {
        $product = $media->product;

        // Check ownership
        if ($product->user_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'You are not allowed to delete this media.'
            ], 403);
        }

        Storage::disk('public')->delete($media->path);

        $media->delete();

        return response()->json([
            'status' => true,
            'message' => 'Media deleted successfully.'
        ]);
    }


    /**
     * Update media order
     */
    public function reorder(Request $request, Product $product)
    {
        if ($product->user_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'You are not allowed to modify this product.'
            ], 403);
        }

        $request->validate([
            'media' => 'required|array',
            'media.*.id' => 'required|integer|exists:product_media,id',
            'media.*.order' => 'required|integer|min:1|max:8',
        ]);

        foreach ($request->media as $item) {

            $media = ProductMedia::where('id', $item['id'])
                ->where('product_id', $product->id)
                ->first();

            if ($media) {
                $media->update([
                    'order' => $item['order']
                ]);
            }
        }

        $product->load([
            'media' => function ($query) {
                $query->orderBy('order');
            }
        ]);

        $media = $product->media->map(function ($item) {

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'type' => $item->type,
                'path' => $item->path,
                'url' => Storage::disk('public')->url($item->path),
                'order' => $item->order,
            ];

        });

        return response()->json([
            'status' => true,
            'message' => 'Media order updated successfully.',
            'media' => $media
        ]);
    }
}