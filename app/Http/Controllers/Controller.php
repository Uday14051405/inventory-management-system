<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "Inventory Management System API",
    description: "Modern, high-integrity, secure Laravel 11 REST API designed to handle standard and versioned operations across inventory categories, suppliers, products, stock adjustments, purchase orders, and sales orders. Built with consistent JSON envelopes, RBAC rules (Admin, Manager, Staff), Sanctum rate limiting (60 req/min), transactional safety, and business-focused log traces.",
    contact: new OA\Contact(name: "Development Team", email: "admin@inventory.com")
)]
#[OA\Server(
    url: "/api/v1",
    description: "Primary Version 1 API Server (Rate Limited & Versioned)"
)]

#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    name: "Authorization",
    in: "header",
    bearerFormat: "JWT",
    scheme: "bearer",
    description: "Enter your token in format: Bearer <token>"
)]
abstract class Controller
{
    //
}
