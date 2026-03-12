<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;

class CompanyPublicController extends Controller
{
    /**
     * Infos publiques de l’entreprise
     * GET /api/company
     */
    public function show()
    {
        $company = Company::query()->first();

        if (!$company) {
            return response()->json(null);
        }

        return response()->json([
            'name' => $company->name,
            'address' => $company->address,

            'phone' => $company->phone,
            'whatsapp' => $company->whatsapp,
            'email' => $company->email,

            'logo_url' => $company->logo_url,

            'socials' => [
                'facebook' => $company->facebook_url,
                'instagram' => $company->instagram_url,
                'tiktok' => $company->tiktok_url,
                'x' => $company->x_url,
                'youtube' => $company->youtube_url,
                'website' => $company->website_url,
            ],
        ]);
    }
}
