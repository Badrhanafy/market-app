<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Slider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SliderController extends Controller
{
    /**
     * Public: Get active sliders for mobile app.
     */
    public function index()
    {
        $sliders = Slider::where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(function ($slider) {
                return [
                    'id' => $slider->id,
                    'title' => $slider->title,
                    'eyebrow' => $slider->eyebrow,
                    'cta' => $slider->cta,
                    'image' => asset('storage/' . $slider->image),
                    'route' => $slider->route,
                    'route_params' => $slider->route_params,
                    'sort_order' => $slider->sort_order,
                ];
            });

        return response()->json([
            'success' => true,
            'sliders' => $sliders,
        ]);
    }

    /**
     * Admin: Get all sliders, including inactive ones.
     */
    public function adminIndex(Request $request)
    {
        $this->checkAdmin($request);

        return response()->json([
            'success' => true,
            'sliders' => Slider::orderBy('sort_order')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($slider) => $this->formatSlider($slider)),
        ]);
    }

    /**
     * Admin: Create slider.
     */
    public function store(Request $request)
    {
        $this->checkAdmin($request);
         $this->prepareRouteParams($request);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'eyebrow' => ['nullable', 'string', 'max:255'],
            'cta' => ['nullable', 'string', 'max:100'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'route' => ['nullable', 'string', 'max:255'],
             'route_params' => ['nullable', 'array'],
              'route_params.*' => ['nullable'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $validated['image'] = $request->file('image')
            ->store('sliders', 'public');

        $slider = Slider::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Slider created successfully.',
            'slider' => $this->formatSlider($slider),
        ], 201);
    }

    /**
     * Admin: Update slider.
     */
    public function update(Request $request, Slider $slider)
    {
        $this->checkAdmin($request);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'eyebrow' => ['nullable', 'string', 'max:255'],
            'cta' => ['nullable', 'string', 'max:100'],
            'image' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'route' => ['nullable', 'string', 'max:255'],
             'route_params' => ['nullable', 'array'],
             'route_params.*' => ['nullable'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($request->hasFile('image')) {
            if ($slider->image) {
                Storage::disk('public')->delete($slider->image);
            }

            $validated['image'] = $request->file('image')
                ->store('sliders', 'public');
        }

        $slider->update($validated);
        $slider->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Slider updated successfully.',
            'slider' => $this->formatSlider($slider),
        ]);
    }

    /**
     * Admin: Delete slider.
     */
    public function destroy(Request $request, Slider $slider)
    {
        $this->checkAdmin($request);

        if ($slider->image) {
            Storage::disk('public')->delete($slider->image);
        }

        $slider->delete();

        return response()->json([
            'success' => true,
            'message' => 'Slider deleted successfully.',
        ]);
    }

    /**
     * Admin authorization.
     */
    private function checkAdmin(Request $request): void
    {
        abort_unless(
            $request->user() && $request->user()->is_admin,
            403,
            'Unauthorized. Admin access required.'
        );
    }

    /**
     * Format slider response.
     */
    private function formatSlider(Slider $slider): array
    {
        return [
            'id' => $slider->id,
            'title' => $slider->title,
            'eyebrow' => $slider->eyebrow,
            'cta' => $slider->cta,
            'image' => asset('storage/' . $slider->image),
            'route' => $slider->route,
            'is_active' => $slider->is_active,
            'sort_order' => $slider->sort_order,
            'created_at' => $slider->created_at,
            'route_params' => $slider->route_params,
            'updated_at' => $slider->updated_at,
        ];
    }
    private function prepareRouteParams(Request $request): void
{
    $params = $request->input('route_params');

    if (is_string($params)) {
        $decoded = json_decode($params, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            $request->merge([
                'route_params' => $decoded,
            ]);
        }
    }
}
}