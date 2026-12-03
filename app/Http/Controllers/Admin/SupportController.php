<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RmaStatus;
use App\Http\Controllers\Controller;
use App\Models\ProductQuestion;
use App\Models\RmaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function index(): Response
    {
        $rmas = RmaRequest::with([
            'user:id,name,email',
            'order:id,order_number',
            'orderItem:id,product_name,variant_name',
        ])
            ->latest()
            ->get()
            ->map(fn (RmaRequest $r): array => [
                'id' => $r->id,
                'rma_number' => $r->rma_number,
                'customer_name' => $r->user->name,
                'order_number' => $r->order->order_number,
                'product_name' => $r->orderItem->product_name,
                'variant_name' => $r->orderItem->variant_name,
                'serial_number' => $r->serial_number,
                'issue_category' => $r->issue_category,
                'description' => $r->description,
                'resolution_type' => $r->resolution_type,
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'admin_notes' => $r->admin_notes,
                'created_at' => $r->created_at->translatedFormat('d M Y H:i'),
            ])->all();

        $questions = ProductQuestion::with(['product:id,name,slug', 'user:id,name', 'answeredBy:id,name'])
            ->latest()
            ->get()
            ->map(fn (ProductQuestion $q): array => [
                'id' => $q->id,
                'product_name' => $q->product->name,
                'product_slug' => $q->product->slug,
                'customer_name' => $q->user->name,
                'question' => $q->question,
                'answer' => $q->answer,
                'answered_by' => $q->answeredBy?->name,
                'created_at' => $q->created_at->translatedFormat('d M Y H:i'),
            ])->all();

        return Inertia::render('Admin/Support/Index', [
            'rmas' => $rmas,
            'questions' => $questions,
            'rmaStatuses' => collect(RmaStatus::cases())->map(fn (RmaStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
        ]);
    }

    public function updateRma(Request $request, RmaRequest $rma): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(RmaStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = RmaStatus::from($validated['status']);

        $rma->update([
            'status' => $newStatus,
            'admin_notes' => $validated['admin_notes'],
            'resolved_at' => in_array($newStatus, [RmaStatus::Completed, RmaStatus::Rejected, RmaStatus::Refunded], true)
                ? now()
                : null,
        ]);

        return back()->with('success', "Tiket RMA {$rma->rma_number} diperbarui.");
    }

    public function answerQuestion(Request $request, ProductQuestion $question): RedirectResponse
    {
        $validated = $request->validate([
            'answer' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $question->update([
            'answer' => $validated['answer'],
            'answered_by' => $request->user()->id,
            'answered_at' => now(),
        ]);

        return back()->with('success', 'Jawaban diskusi produk telah dipublikasikan.');
    }
}
