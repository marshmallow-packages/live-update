<?php

namespace Marshmallow\LiveUpdate\Http\Controllers;

use Illuminate\Http\Resources\MergeValue;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;
use Marshmallow\LiveUpdate\CopyableActionInterface;
use Marshmallow\LiveUpdate\TextLiveUpdate;

class LiveUpdateController extends Controller
{
    public function update(NovaRequest $request)
    {
        $resource = $this->authorizedResource($request, $request->input('id'));
        $field = $this->liveUpdateFieldOrFail($request, $resource, $request->input('attribute'));

        $resourceValidationRules = $resource::rulesForUpdate($request);
        $fieldValidationRules = Arr::get($resourceValidationRules, $field->attribute);

        if (!empty($fieldValidationRules)) {
            $request->validate([
                'value' => $fieldValidationRules,
            ]);
        }

        $model = $resource->model();
        $model->{$field->attribute} = $request->input('value');
        $model->save();
    }

    public function runCopyableAction($resource, $resourceId, NovaRequest $request)
    {
        $resource = $this->authorizedResource($request, $resourceId);

        // The action class is never taken from the request. The request only
        // selects one of the actions that is defined on a field of the resource.
        $action_class = $this->liveUpdateFields($request, $resource)
            ->map(fn (TextLiveUpdate $field) => Arr::get($field->meta(), 'copyableAction'))
            ->filter()
            ->first(fn ($action_class) => $action_class === $request->input('action_class'));

        abort_unless(
            $action_class && is_subclass_of($action_class, CopyableActionInterface::class),
            403
        );

        $response = (new $action_class)->execute($resource->model());

        return response()->json([
            'value' => $response,
        ]);
    }

    public function listen($resource, $resourceId, NovaRequest $request)
    {
        $resource = $this->authorizedResource($request, $resourceId);
        $field = $this->liveUpdateFieldOrFail($request, $resource, $request->input('attribute'));

        $callback = $field->listnerCallback;
        if (!$callback) {
            return response()->json([
                'value' => null,
            ]);
        }

        return response()->json([
            'value' => $callback($request->value, $field->attribute, $resource->model(), $request),
        ]);
    }

    /**
     * Find the resource for the request and make sure the user may update it.
     */
    protected function authorizedResource(NovaRequest $request, $resourceId): Resource
    {
        $model = $request->model()->findOrFail($resourceId);
        $resource = $request->newResourceWith($model);

        $resource->authorizeToUpdate($request);

        return $resource;
    }

    /**
     * Only attributes that are defined as a live update field on the
     * resource can be read or changed through this controller.
     */
    protected function liveUpdateFieldOrFail(NovaRequest $request, Resource $resource, $attribute): TextLiveUpdate
    {
        $field = $this->liveUpdateFields($request, $resource)
            ->first(fn (TextLiveUpdate $field) => $field->attribute === $attribute);

        abort_if(is_null($field), 403);

        return $field;
    }

    /**
     * The live update fields on the resource that the user is allowed to see.
     */
    protected function liveUpdateFields(NovaRequest $request, Resource $resource): Collection
    {
        $fields = [];

        foreach (['fields', 'fieldsForIndex', 'fieldsForDetail'] as $method) {
            if (method_exists($resource, $method)) {
                $fields = array_merge($fields, $this->flattenFields($resource->{$method}($request)));
            }
        }

        return collect($fields)
            ->filter(fn ($field) => $field instanceof TextLiveUpdate)
            ->filter(fn (TextLiveUpdate $field) => $field->authorize($request))
            ->values();
    }

    /**
     * Fields can be wrapped in panels, which are merge values.
     */
    protected function flattenFields($fields): array
    {
        $flattened = [];

        foreach ($fields as $field) {
            if ($field instanceof MergeValue) {
                $flattened = array_merge($flattened, $this->flattenFields($field->data));
            } else {
                $flattened[] = $field;
            }
        }

        return $flattened;
    }
}
