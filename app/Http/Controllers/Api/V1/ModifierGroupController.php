<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreModifierGroupRequest;
use App\Http\Requests\Menu\UpdateModifierGroupRequest;
use App\Http\Resources\ModifierGroupResource;
use App\Models\ModifierGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ModifierGroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = ModifierGroup::query()
            ->with('modifiers')
            ->orderBy('id');
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->whereLike('name', "%{$search}%");
        }

        return ModifierGroupResource::collection($query->get());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreModifierGroupRequest $request): JsonResponse
    {
        $modifierGroup = ModifierGroup::query()->create($request->validated())->refresh();
        $modifierGroup->load('modifiers');

        return (new ModifierGroupResource($modifierGroup))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ModifierGroup $modifierGroup): ModifierGroupResource
    {
        $modifierGroup->load('modifiers');

        return new ModifierGroupResource($modifierGroup);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateModifierGroupRequest $request, ModifierGroup $modifierGroup): ModifierGroupResource
    {
        $modifierGroup->update($request->validated());
        $modifierGroup->load('modifiers');

        return new ModifierGroupResource($modifierGroup);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ModifierGroup $modifierGroup): Response
    {
        $modifierGroup->delete();

        return response()->noContent();
    }
}
