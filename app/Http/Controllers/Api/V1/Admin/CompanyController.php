<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanyController extends Controller
{
    /**
     * Retourne la config entreprise (1 seule ligne)
     * GET /api/admin/company
     */
    public function show()
    {
        $company = Company::query()->first();

        // si pas encore créée, on retourne un objet vide (ou tu peux seed)
        if (!$company) {
            return response()->json([
                'data' => null,
                'message' => 'Aucune entreprise configurée'
            ]);
        }

        return response()->json(['data' => $company]);
    }

    /**
     * Crée ou met à jour l’entreprise (upsert)
     * POST /api/admin/company
     */
    public function upsert(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:255'],

            'bank_account' => ['nullable', 'string', 'max:120'],
            'idnat' => ['nullable', 'string', 'max:120'],
            'rccm' => ['nullable', 'string', 'max:120'],
            'tax_number' => ['nullable', 'string', 'max:120'],

            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:180'],

            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'x_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],

            // logo: multipart/form-data
            'logo' => ['nullable', 'image', 'max:2048'], // 2MB
        ]);

        $company = Company::query()->first() ?? new Company();

        // gestion logo
        if ($request->hasFile('logo')) {
            // supprimer ancien logo si existe
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }

            $path = $request->file('logo')->store('company', 'public');
            $data['logo_path'] = $path;
        }

        $company->fill($data);
        $company->save();

        return response()->json([
            'message' => 'Entreprise mise à jour avec succès',
            'data' => $company
        ]);
    }

    /**
     * Supprimer seulement le logo
     * DELETE /api/admin/company/logo
     */
    public function deleteLogo()
    {
        $company = Company::query()->firstOrFail();

        if ($company->logo_path) {
            Storage::disk('public')->delete($company->logo_path);
            $company->logo_path = null;
            $company->save();
        }

        return response()->json([
            'message' => 'Logo supprimé',
            'data' => $company
        ]);
    }
}
