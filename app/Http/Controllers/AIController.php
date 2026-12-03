<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\Customer;
use App\Models\Order;
use App\Services\AIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AIController extends Controller
{
    public function __construct(
        private readonly AIService $aiService,
    ) {}

    public function customerIndex(Request $request): View
    {
        $user = $request->user();
        $customer = Customer::where('user_id', $user->id)->first();
        $orders = $customer
            ? Order::with('delivery')->where('customer_id', $customer->id)->orderByDesc('id')->limit(6)->get()
            : collect();

        $conversations = AiConversation::query()
            ->where('user_id', $user->id)
            ->where('context_type', 'chatbot')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->reverse()
            ->values();

        return view('customer.ai-chatbot', compact('orders', 'conversations'));
    }

    public function customerAsk(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:800'],
        ], [
            'question.required' => 'Pertanyaan tidak boleh kosong.',
        ]);

        $result = $this->aiService->customerChat($request->user(), $validated['question']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'answer' => $result['answer'],
                'provider' => $result['provider'],
                'order_code' => $result['order_code'],
                'created_at' => $result['conversation']->created_at->format('H:i'),
            ]);
        }

        return back()->with('ai_answer', $result['answer']);
    }

    public function adminIndex(Request $request): View
    {
        $pendingOrders = Order::with(['customer', 'items.product'])
            ->where('status', Order::STATUS_PENDING)
            ->orderByDesc('id')
            ->get();

        $customers = Customer::orderBy('company_name')->get();
        $products = \App\Models\Product::where('is_active', true)->orderBy('product_name')->get();
        $history = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->where('context_type', 'order_assistant')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.ai-assistant', compact('pendingOrders', 'customers', 'products', 'history'));
    }

    public function adminAnalyze(Request $request): JsonResponse|RedirectResponse
    {
        $payload = $request->all();

        if (! empty($payload['order_id'])) {
            $order = Order::with(['customer', 'items'])->findOrFail($payload['order_id']);
            $payload = [
                'customer_id' => $order->customer_id,
                'order_date' => $order->order_date?->toDateString(),
                'delivery_address' => $order->delivery_address,
                'notes' => $order->notes,
                'items' => $order->items->map(fn ($i) => [
                    'product_id' => $i->product_id,
                    'quantity' => $i->quantity,
                ])->all(),
            ];
        }

        $result = $this->aiService->analyzeOrderDraft($payload, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'answer' => $result['answer'],
                'provider' => $result['provider'],
                'warnings' => $result['warnings'],
                'is_complete' => $result['is_complete'],
            ]);
        }

        return redirect()->route('admin.ai.index')->with('ai_result', $result);
    }

    public function operationalIndex(Request $request): View
    {
        $analysis = $this->aiService->recommendDeliveries($request->user());
        $history = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->where('context_type', 'delivery_recommendation')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('shared.ai-delivery-assistant', compact('analysis', 'history'));
    }

    public function operationalAsk(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['nullable', 'string', 'max:800'],
        ]);

        $analysis = $this->aiService->recommendDeliveries($request->user(), $validated['question'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'answer' => $analysis['answer'],
                'provider' => $analysis['provider'],
                'recommendations' => $analysis['recommendations'],
            ]);
        }

        $targetRoute = $request->user()->role === 'manager' ? 'manager.ai.index' : 'operational.ai.index';

        return redirect()->route($targetRoute)->with('ai_analysis', $analysis);
    }
}
