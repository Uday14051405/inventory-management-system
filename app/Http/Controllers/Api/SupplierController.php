<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreSupplierRequest;
use App\Http\Requests\Supplier\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use App\Repositories\SupplierRepositoryInterface;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class SupplierController extends Controller
{
    use HttpResponses;

    protected SupplierRepositoryInterface $supplierRepo;

    public function __construct(SupplierRepositoryInterface $supplierRepo)
    {
        $this->supplierRepo = $supplierRepo;
    }

    #[OA\Get(
        path: "/suppliers",
        summary: "Display a listing of suppliers",
        tags: ["Suppliers"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\QueryParameter(name: "search", description: "Search by supplier name, email, or GST number", required: false, schema: new OA\Schema(type: "string")),
            new OA\QueryParameter(name: "sort_by", description: "Sort field", required: false, schema: new OA\Schema(type: "string", default: "created_at")),
            new OA\QueryParameter(name: "sort_order", description: "Sort direction", required: false, schema: new OA\Schema(type: "string", enum: ["asc", "desc"], default: "desc")),
            new OA\QueryParameter(name: "trashed", description: "Include soft-deleted records", required: false, schema: new OA\Schema(type: "string", enum: ["with", "only"])),
            new OA\QueryParameter(name: "per_page", description: "Items per page", required: false, schema: new OA\Schema(type: "integer", default: 15)),
            new OA\QueryParameter(name: "page", description: "Page number", required: false, schema: new OA\Schema(type: "integer", default: 1))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Suppliers retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Suppliers retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_name", type: "string", example: "Acme Corp"),
                                new OA\Property(property: "email", type: "string", example: "acme@example.com"),
                                new OA\Property(property: "phone", type: "string", example: "+1234567890"),
                                new OA\Property(property: "address", type: "string", example: "123 Industrial Way"),
                                new OA\Property(property: "gst_number", type: "string", example: "22AAAAA0000A1Z5"),
                                new OA\Property(property: "deleted_at", type: "string", format: "date-time", nullable: true, example: null),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        )),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated"
            )
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Supplier::class);

        $perPage = $request->query('per_page', 15);
        $filters = $request->only(['search', 'sort_by', 'sort_order', 'trashed']);

        $suppliers = $this->supplierRepo->searchAndPaginate($filters, $perPage);

        return $this->successResponse(SupplierResource::collection($suppliers), 'Suppliers retrieved successfully');
    }

    #[OA\Post(
        path: "/suppliers",
        summary: "Store a newly created supplier",
        tags: ["Suppliers"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["supplier_name", "email"],
                properties: [
                    new OA\Property(property: "supplier_name", type: "string", example: "Acme Corp"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "acme@example.com"),
                    new OA\Property(property: "phone", type: "string", example: "+1234567890"),
                    new OA\Property(property: "address", type: "string", example: "123 Industrial Way"),
                    new OA\Property(property: "gst_number", type: "string", pattern: "^\d{2}[A-Z]{5}\d{4}[A-Z]{1}[A-Z\d]{1}[Z]{1}[A-Z\d]{1}$", description: "Must follow strict Indian GSTIN regex standard format", example: "22AAAAA0000A1Z5")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Supplier created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Supplier created successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_name", type: "string", example: "Acme Corp"),
                                new OA\Property(property: "email", type: "string", example: "acme@example.com"),
                                new OA\Property(property: "phone", type: "string", example: "+1234567890"),
                                new OA\Property(property: "address", type: "string", example: "123 Industrial Way"),
                                new OA\Property(property: "gst_number", type: "string", example: "22AAAAA0000A1Z5"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Validation errors occurred"),
                        new OA\Property(property: "errors", type: "object",
                            properties: [
                                new OA\Property(property: "email", type: "array", items: new OA\Items(type: "string", example: "The email has already been taken.")),
                                new OA\Property(property: "gst_number", type: "array", items: new OA\Items(type: "string", example: "The gst number format is invalid."))
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            )
        ]
    )]
    public function store(StoreSupplierRequest $request): JsonResponse
    {
        Gate::authorize('create', Supplier::class);

        $supplier = $this->supplierRepo->create($request->validated());

        return $this->successResponse(new SupplierResource($supplier), 'Supplier created successfully', 201);
    }

    #[OA\Get(
        path: "/suppliers/{id}",
        summary: "Display the specified supplier with products list",
        tags: ["Suppliers"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Supplier ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Supplier retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Supplier retrieved successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_name", type: "string", example: "Acme Corp"),
                                new OA\Property(property: "email", type: "string", example: "acme@example.com"),
                                new OA\Property(property: "phone", type: "string", example: "+1234567890"),
                                new OA\Property(property: "address", type: "string", example: "123 Industrial Way"),
                                new OA\Property(property: "gst_number", type: "string", example: "22AAAAA0000A1Z5"),
                                new OA\Property(property: "products", type: "array", items: new OA\Items(type: "object"), description: "Eager-loaded products supplied by this supplier"),
                                new OA\Property(property: "deleted_at", type: "string", format: "date-time", nullable: true, example: null),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Supplier Not Found"
            )
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $supplier = $this->supplierRepo->findOrFail($id, ['*'], ['products']);

        Gate::authorize('view', $supplier);

        return $this->successResponse(new SupplierResource($supplier), 'Supplier retrieved successfully');
    }

    #[OA\Put(
        path: "/suppliers/{id}",
        summary: "Update the specified supplier",
        tags: ["Suppliers"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Supplier ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "supplier_name", type: "string", example: "Acme Corp Ltd"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "info@acme.com"),
                    new OA\Property(property: "phone", type: "string", example: "+1999999999"),
                    new OA\Property(property: "address", type: "string", example: "456 Industrial Parkway"),
                    new OA\Property(property: "gst_number", type: "string", pattern: "^\d{2}[A-Z]{5}\d{4}[A-Z]{1}[A-Z\d]{1}[Z]{1}[A-Z\d]{1}$", example: "22AAAAA0000A1Z5")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Supplier updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Supplier updated successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_name", type: "string", example: "Acme Corp Ltd"),
                                new OA\Property(property: "email", type: "string", example: "info@acme.com"),
                                new OA\Property(property: "phone", type: "string", example: "+1999999999"),
                                new OA\Property(property: "address", type: "string", example: "456 Industrial Parkway"),
                                new OA\Property(property: "gst_number", type: "string", example: "22AAAAA0000A1Z5"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Supplier Not Found"
            )
        ]
    )]
    public function update(UpdateSupplierRequest $request, int $id): JsonResponse
    {
        $supplier = $this->supplierRepo->findOrFail($id);

        Gate::authorize('update', $supplier);

        $updatedSupplier = $this->supplierRepo->update($id, $request->validated());

        return $this->successResponse(new SupplierResource($updatedSupplier), 'Supplier updated successfully');
    }

    #[OA\Delete(
        path: "/suppliers/{id}",
        summary: "Soft delete the specified supplier",
        description: "Only Admin role can perform this operation.",
        tags: ["Suppliers"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Supplier ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Supplier deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Supplier deleted successfully"),
                        new OA\Property(property: "data", type: "null"),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Supplier Not Found"
            )
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $supplier = $this->supplierRepo->findOrFail($id);

        Gate::authorize('delete', $supplier);

        $this->supplierRepo->delete($id);

        return $this->successResponse(null, 'Supplier deleted successfully');
    }

    #[OA\Post(
        path: "/suppliers/{id}/restore",
        summary: "Restore the specified soft-deleted supplier",
        tags: ["Suppliers"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Soft-deleted Supplier ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Supplier restored successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Supplier restored successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_name", type: "string", example: "Acme Corp"),
                                new OA\Property(property: "email", type: "string", example: "acme@example.com"),
                                new OA\Property(property: "phone", type: "string", example: "+1234567890"),
                                new OA\Property(property: "address", type: "string", example: "123 Industrial Way"),
                                new OA\Property(property: "gst_number", type: "string", example: "22AAAAA0000A1Z5"),
                                new OA\Property(property: "deleted_at", type: "string", format: "date-time", nullable: true, example: null),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Supplier Not Found in Trashed"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            )
        ]
    )]
    public function restore(int $id): JsonResponse
    {
        // Find including trashed records
        $supplier = Supplier::onlyTrashed()->findOrFail($id);

        Gate::authorize('update', $supplier);

        $supplier->restore();

        return $this->successResponse(new SupplierResource($supplier), 'Supplier restored successfully');
    }
}
