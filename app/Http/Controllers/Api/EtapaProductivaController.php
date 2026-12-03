<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEtapaProductivaRequest;
use App\Http\Requests\UpdateEtapaProductivaRequest;
use App\Models\EtapaProductiva;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class EtapaProductivaController extends Controller
{
    public function index(): Collection
    {
        return EtapaProductiva::query()->orderBy('orden')->orderBy('id')->get();
    }

    public function store(StoreEtapaProductivaRequest $request): JsonResponse
    {
        $etapa = EtapaProductiva::create($request->validated());

        return response()->json($etapa->fresh(), 201);
    }

    public function show(EtapaProductiva $etapaProductiva): EtapaProductiva
    {
        return $etapaProductiva;
    }

    public function update(UpdateEtapaProductivaRequest $request, EtapaProductiva $etapaProductiva): EtapaProductiva
    {
        $etapaProductiva->update($request->validated());

        return $etapaProductiva->refresh();
    }
}
