<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ModifierSelectionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreModifierRequest;
use App\Http\Requests\Menu\UpdateModifierRequest;
use App\Http\Resources\ModifierResource;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ModifierController extends Controller
{
    public function store(StoreModifierRequest $request, ModifierGroup $modifierGroup): JsonResponse
    {
        $data = $request->validated();

        /** @var Modifier $modifier */
        $modifier = DB::transaction(function () use ($modifierGroup, $data): Modifier {
            if (($data['is_default'] ?? false) === true && $modifierGroup->selection_type === ModifierSelectionType::Single) {
                $modifierGroup->modifiers()->where('is_default', true)->update(['is_default' => false]);
            }

            return $modifierGroup->modifiers()->create($data)->refresh();
        });

        return (new ModifierResource($modifier))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateModifierRequest $request, ModifierGroup $modifierGroup, Modifier $modifier): ModifierResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($modifierGroup, $modifier, $data): void {
            if (($data['is_default'] ?? false) === true && $modifierGroup->selection_type === ModifierSelectionType::Single) {
                $modifierGroup->modifiers()
                    ->whereKeyNot($modifier->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $modifier->update($data);
        });

        return new ModifierResource($modifier->refresh());
    }

    public function destroy(ModifierGroup $modifierGroup, Modifier $modifier): Response
    {
        $modifier->delete();

        return response()->noContent();
    }
}
