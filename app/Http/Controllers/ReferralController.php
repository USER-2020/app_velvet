<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\ReferralPartner;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ReferralController extends Controller
{
    public function index(Request $request): Response
    {
        $partners = ReferralPartner::query()
            ->withCount('leads')
            ->withCount(['leads as converted_count' => fn ($query) => $query->whereIn('status', ['CONVERTED'])])
            ->latest()
            ->get()
            ->map(fn (ReferralPartner $partner) => [
                'id' => $partner->id,
                'name' => $partner->name,
                'email' => $partner->email,
                'type' => $partner->type,
                'code' => $partner->code,
                'active' => $partner->active,
                'leads_count' => $partner->leads_count,
                'converted_count' => $partner->converted_count,
                'url' => url('/apply?ref='.$partner->code),
            ])->values();

        $referred = Lead::query()
            ->with('referralPartner')
            ->whereNotNull('referral_partner_id')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Lead $lead) => [
                'id' => $lead->id,
                'code' => $lead->code,
                'name' => $lead->full_name,
                'type' => $lead->candidate_type,
                'status' => $lead->status?->value,
                'partner' => $lead->referralPartner?->name,
                'created_at' => $lead->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Referrals/Index', [
            'partners' => $partners,
            'referred' => $referred,
            'metrics' => [
                'partners' => ReferralPartner::where('active', true)->count(),
                'leads' => Lead::whereNotNull('referral_partner_id')->count(),
                'converted' => Lead::whereNotNull('referral_partner_id')->where('status', 'CONVERTED')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'type' => ['required', 'in:EXTERNAL,MODEL,MONITOR,STAFF'],
        ]);

        $base = Str::upper(Str::slug($data['name'], '')) ?: 'REFERIDO';
        $code = $base;
        $suffix = 1;
        while (ReferralPartner::where('code', $code)->exists()) {
            $code = $base.$suffix++;
        }

        ReferralPartner::create([...$data, 'code' => $code, 'created_by' => $request->user()->id]);

        return back()->with('success', 'Referidor creado y enlace generado.');
    }

    public function toggle(Request $request, ReferralPartner $referralPartner)
    {
        $referralPartner->update(['active' => ! $referralPartner->active]);

        return back()->with('success', 'Estado del enlace actualizado.');
    }

    public function capture(Request $request)
    {
        $code = Str::upper(trim((string) $request->query('ref')));
        $partner = $code ? ReferralPartner::where('code', $code)->where('active', true)->first() : null;

        if ($partner) {
            $request->session()->put('referral_partner', ['id' => $partner->id, 'code' => $partner->code]);
        }

        return $partner;
    }
}
