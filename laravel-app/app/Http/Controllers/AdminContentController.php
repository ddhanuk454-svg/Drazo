<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminContentController extends Controller
{
    public function marketing(Request $request, string $kind)
    {
        $config = $this->marketingConfig($kind);
        $query = DB::table($config['table'])->orderByDesc('updated_at');
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where($config['search'], 'like', '%' . $term . '%');
        }
        if ($request->has('status')) {
            $query->where('is_active', $request->query('status') === 'active' ? 1 : 0);
        }

        return view('admin.module-list', [
            'title' => $config['title'],
            'sectionTitle' => $config['nav'],
            'description' => $config['description'],
            'columns' => $config['columns'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($item) => [
                'id' => $item->id,
                'cells' => array_map(fn ($column) => $this->marketingCell($item, $column), $config['fields_for_list']),
                'edit_url' => url('/admin/' . $kind . '/' . $item->id . '/edit'),
                'status_url' => url('/admin/' . $kind . '/' . $item->id . '/status'),
                'status_action' => $item->is_active ? 'Deactivate' : 'Activate',
                'status_value' => $item->is_active ? '0' : '1',
                'delete_url' => url('/admin/' . $kind . '/' . $item->id),
            ]),
            'createUrl' => url('/admin/' . $kind . '/create'),
            'filters' => [
                'search' => true,
                'status' => ['active' => 'Active', 'inactive' => 'Inactive'],
            ],
        ]);
    }

    public function createMarketing(string $kind)
    {
        $config = $this->marketingConfig($kind);

        return view('admin.form', [
            'title' => 'Create ' . Str::singular(strtolower($config['nav'])),
            'sectionTitle' => $config['nav'],
            'description' => $config['description'],
            'action' => url('/admin/' . $kind),
            'httpMethod' => 'POST',
            'submitLabel' => 'Save',
            'fields' => $this->marketingFields($config, null),
        ]);
    }

    public function storeMarketing(Request $request, string $kind)
    {
        $config = $this->marketingConfig($kind);
        $validated = $request->validate($this->marketingValidationRules($config, $request));
        $values = $config['transform']($validated, $request);
        $now = now();
        $values['created_at'] = $now;
        $values['updated_at'] = $now;
        DB::table($config['table'])->insert($values);
        $this->log($request, $kind . '.created', 'Created ' . Str::singular($config['nav']) . ' ' . $config['label']($values));

        return redirect('/admin/' . $kind)->with('success', Str::singular($config['nav']) . ' created.');
    }

    public function editMarketing(string $kind, int $itemId)
    {
        $config = $this->marketingConfig($kind);
        $item = DB::table($config['table'])->where('id', $itemId)->first();
        abort_if(! $item, 404);

        return view('admin.form', [
            'title' => 'Edit ' . Str::singular(strtolower($config['nav'])),
            'sectionTitle' => $config['nav'],
            'description' => $config['description'],
            'action' => url('/admin/' . $kind . '/' . $itemId),
            'httpMethod' => 'PUT',
            'submitLabel' => 'Save changes',
            'fields' => $this->marketingFields($config, $item),
        ]);
    }

    public function updateMarketing(Request $request, string $kind, int $itemId)
    {
        $config = $this->marketingConfig($kind);
        $item = DB::table($config['table'])->where('id', $itemId)->first();
        abort_if(! $item, 404);
        $validated = $request->validate($this->marketingValidationRules($config, $request, $itemId));
        $values = $config['transform']($validated, $request);
        $values['updated_at'] = now();
        DB::table($config['table'])->where('id', $itemId)->update($values);
        $this->log($request, $kind . '.updated', 'Updated ' . Str::singular($config['nav']) . ' #' . $itemId);

        return redirect('/admin/' . $kind)->with('success', Str::singular($config['nav']) . ' updated.');
    }

    public function toggleMarketing(Request $request, string $kind, int $itemId)
    {
        $config = $this->marketingConfig($kind);
        $item = DB::table($config['table'])->where('id', $itemId)->first();
        abort_if(! $item, 404);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        DB::table($config['table'])->where('id', $itemId)->update([
            'is_active' => $validated['is_active'],
            'updated_at' => now(),
        ]);
        $this->log($request, $kind . '.status', 'Changed ' . Str::singular($config['nav']) . ' #' . $itemId . ' visibility');

        return back()->with('success', 'Visibility updated.');
    }

    public function deleteMarketing(Request $request, string $kind, int $itemId)
    {
        $config = $this->marketingConfig($kind);
        $item = DB::table($config['table'])->where('id', $itemId)->first();
        abort_if(! $item, 404);
        DB::table($config['table'])->where('id', $itemId)->delete();
        $this->log($request, $kind . '.deleted', 'Deleted ' . Str::singular($config['nav']) . ' #' . $itemId);

        return back()->with('success', Str::singular($config['nav']) . ' deleted.');
    }

    public function settings()
    {
        $saved = DB::table('website_settings')->pluck('setting_value', 'setting_key')->all();
        $fields = [];
        foreach ($this->siteSettingDefinitions() as $key => $definition) {
            $fields[] = [
                'name' => $key,
                'label' => $definition['label'],
                'type' => $definition['type'] ?? 'text',
                'value' => old($key, $saved[$key] ?? $definition['default']),
                'required' => false,
                'rows' => 4,
            ];
        }

        return view('admin.form', [
            'title' => 'Website settings',
            'sectionTitle' => 'Website settings',
            'description' => 'Update storefront identity, homepage copy, legal text and footer content.',
            'action' => route('admin.settings.update'),
            'httpMethod' => 'PUT',
            'submitLabel' => 'Save website settings',
            'fields' => $fields,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $rules = [];
        foreach ($this->siteSettingDefinitions() as $key => $definition) {
            $rules[$key] = ['nullable', 'string', 'max:' . ($definition['max'] ?? 5000)];
        }
        $validated = $request->validate($rules);
        DB::transaction(function () use ($validated, $request): void {
            foreach ($this->siteSettingDefinitions() as $key => $definition) {
                DB::table('website_settings')->updateOrInsert(
                    ['setting_key' => $key],
                    [
                        'setting_value' => trim((string) ($validated[$key] ?? '')),
                        'updated_by' => $request->session()->get('user_id'),
                        'updated_at' => now(),
                    ]
                );
            }
        });
        $this->log($request, 'site.settings', 'Updated storefront content settings');

        return back()->with('success', 'Website settings saved.');
    }

    public function reviews(Request $request)
    {
        $query = DB::table('reviews as r')
            ->join('products as p', 'p.id', '=', 'r.product_id')
            ->join('users as u', 'u.id', '=', 'r.customer_id')
            ->select('r.id', 'r.rating', 'r.title', 'r.body', 'r.status', 'r.created_at', 'p.name as product_name', 'u.full_name')
            ->orderByDesc('r.created_at');
        if ($request->filled('status') && in_array($request->query('status'), ['pending', 'published', 'rejected'], true)) {
            $query->where('r.status', $request->query('status'));
        }

        return view('admin.module-list', [
            'title' => 'Review moderation',
            'sectionTitle' => 'Reviews',
            'description' => 'Publish or reject customer product reviews.',
            'columns' => ['Product', 'Customer', 'Rating', 'Review', 'Status', 'Date'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($review) => [
                'id' => $review->id,
                'cells' => [
                    $review->product_name,
                    $review->full_name,
                    $review->rating . ' / 5',
                    Str::limit(trim(($review->title ?: '') . ' ' . ($review->body ?: '')), 60),
                    ucfirst($review->status),
                    \Illuminate\Support\Carbon::parse($review->created_at)->format('M j, Y'),
                ],
                'status_url' => route('admin.reviews.status', $review->id),
                'status_options' => ['published' => 'Publish', 'rejected' => 'Reject', 'pending' => 'Set pending'],
            ]),
            'filters' => [
                'status' => ['pending' => 'Pending', 'published' => 'Published', 'rejected' => 'Rejected'],
            ],
        ]);
    }

    public function updateReviewStatus(Request $request, int $reviewId)
    {
        $review = DB::table('reviews')->where('id', $reviewId)->first();
        abort_if(! $review, 404);
        $validated = $request->validate(['status' => ['required', Rule::in(['pending', 'published', 'rejected'])]]);
        DB::table('reviews')->where('id', $reviewId)->update(['status' => $validated['status'], 'updated_at' => now()]);
        $this->log($request, 'review.status', 'Review #' . $reviewId . ' set to ' . $validated['status']);

        return back()->with('success', 'Review status updated.');
    }

    public function complaints()
    {
        $query = DB::table('complaints as c')
            ->join('users as u', 'u.id', '=', 'c.customer_id')
            ->leftJoin('orders as o', 'o.id', '=', 'c.order_id')
            ->select('c.id', 'c.subject', 'c.status', 'c.created_at', 'u.full_name', 'o.order_number')
            ->orderByDesc('c.created_at');

        return view('admin.module-list', [
            'title' => 'Customer complaints',
            'sectionTitle' => 'Complaints',
            'description' => 'Track customer issues and resolve or close requests.',
            'columns' => ['Subject', 'Customer', 'Order', 'Status', 'Created'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($complaint) => [
                'id' => $complaint->id,
                'cells' => [
                    $complaint->subject,
                    $complaint->full_name,
                    $complaint->order_number ?: '—',
                    ucfirst(str_replace('_', ' ', $complaint->status)),
                    \Illuminate\Support\Carbon::parse($complaint->created_at)->format('M j, Y'),
                ],
                'edit_url' => route('admin.complaints.edit', $complaint->id),
            ]),
            'filters' => [],
        ]);
    }

    public function editComplaint(int $complaintId)
    {
        $complaint = DB::table('complaints')->where('id', $complaintId)->first();
        abort_if(! $complaint, 404);

        return view('admin.form', [
            'title' => 'Resolve complaint',
            'sectionTitle' => 'Complaints',
            'description' => $complaint->subject,
            'action' => route('admin.complaints.update', $complaintId),
            'httpMethod' => 'PUT',
            'submitLabel' => 'Save complaint update',
            'fields' => [
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'value' => old('status', $complaint->status), 'options' => ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed']],
                ['name' => 'admin_note', 'label' => 'Admin note', 'type' => 'textarea', 'value' => old('admin_note', $complaint->admin_note)],
            ],
        ]);
    }

    public function updateComplaint(Request $request, int $complaintId)
    {
        $complaint = DB::table('complaints')->where('id', $complaintId)->first();
        abort_if(! $complaint, 404);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'admin_note' => ['nullable', 'string', 'max:4000'],
        ]);
        DB::table('complaints')->where('id', $complaintId)->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'],
            'resolved_by' => in_array($validated['status'], ['resolved', 'closed'], true) ? $request->session()->get('user_id') : null,
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? now() : null,
            'updated_at' => now(),
        ]);
        $this->log($request, 'complaint.updated', 'Updated complaint #' . $complaintId . ' to ' . $validated['status']);

        return redirect()->route('admin.complaints')->with('success', 'Complaint updated.');
    }

    public function tickets()
    {
        $query = DB::table('support_tickets as t')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->select('t.id', 't.subject', 't.status', 't.created_at', 't.sender_name', 't.sender_email', 'u.full_name')
            ->orderByDesc('t.created_at');

        return view('admin.module-list', [
            'title' => 'Support tickets',
            'sectionTitle' => 'Support tickets',
            'description' => 'Track customer messages and support requests.',
            'columns' => ['Subject', 'Customer', 'Email', 'Status', 'Created'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($ticket) => [
                'id' => $ticket->id,
                'cells' => [$ticket->subject, $ticket->full_name ?: ($ticket->sender_name ?: 'Guest'), $ticket->sender_email ?: '—', ucfirst($ticket->status), \Illuminate\Support\Carbon::parse($ticket->created_at)->format('M j, Y')],
                'edit_url' => route('admin.tickets.edit', $ticket->id),
            ]),
            'createUrl' => route('admin.tickets.create'),
            'filters' => [],
        ]);
    }

    public function createTicket()
    {
        $users = DB::table('users')->whereIn('role', ['customer', 'seller'])->orderBy('full_name')->pluck('full_name', 'id')->all();

        return view('admin.form', [
            'title' => 'Record support request',
            'sectionTitle' => 'Support tickets',
            'description' => 'Record a message received by the support team.',
            'action' => route('admin.tickets.store'),
            'httpMethod' => 'POST',
            'submitLabel' => 'Create ticket',
            'fields' => [
                ['name' => 'user_id', 'label' => 'Customer or seller', 'type' => 'select', 'value' => old('user_id'), 'options' => ['' => 'Guest / not linked'] + $users],
                ['name' => 'subject', 'label' => 'Subject', 'required' => true],
                ['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'required' => true],
            ],
        ]);
    }

    public function storeTicket(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:10000'],
        ]);
        $ticketId = DB::table('support_tickets')->insertGetId([
            'user_id' => $validated['user_id'] ?: null,
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => 'open',
            'assigned_to' => $request->session()->get('user_id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->log($request, 'ticket.created', 'Recorded support ticket #' . $ticketId);

        return redirect()->route('admin.tickets')->with('success', 'Support ticket recorded.');
    }

    public function editTicket(int $ticketId)
    {
        $ticket = DB::table('support_tickets as t')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->where('t.id', $ticketId)
            ->select('t.*', 'u.full_name as account_name', 'u.email as account_email')
            ->first();
        abort_if(! $ticket, 404);

        return view('admin.form', [
            'title' => 'Update support ticket',
            'sectionTitle' => 'Support tickets',
            'description' => $ticket->subject,
            'action' => route('admin.tickets.update', $ticketId),
            'httpMethod' => 'PUT',
            'submitLabel' => 'Save ticket update',
            'fields' => [
                ['name' => 'sender', 'label' => 'From', 'value' => $ticket->sender_name ?: ($ticket->account_name ?: 'Guest'), 'readonly' => true],
                ['name' => 'sender_email', 'label' => 'Email address', 'value' => $ticket->sender_email ?: ($ticket->account_email ?: '—'), 'readonly' => true],
                ['name' => 'message', 'label' => 'Customer message', 'type' => 'textarea', 'value' => $ticket->message, 'readonly' => true, 'rows' => 8],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'value' => old('status', $ticket->status), 'options' => ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed']],
                ['name' => 'admin_note', 'label' => 'Admin note / response', 'type' => 'textarea', 'value' => old('admin_note', $ticket->admin_note)],
            ],
        ]);
    }

    public function updateTicket(Request $request, int $ticketId)
    {
        abort_unless(DB::table('support_tickets')->where('id', $ticketId)->exists(), 404);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'admin_note' => ['nullable', 'string', 'max:4000'],
        ]);
        DB::table('support_tickets')->where('id', $ticketId)->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'],
            'assigned_to' => $request->session()->get('user_id'),
            'updated_at' => now(),
        ]);
        $this->log($request, 'ticket.updated', 'Updated support ticket #' . $ticketId);

        return redirect()->route('admin.tickets')->with('success', 'Support ticket updated.');
    }

    public function reports()
    {
        $report = [
            'orders' => DB::table('orders')->count(),
            'revenue' => DB::table('orders')->where('status', 'delivered')->sum('grand_total'),
            'customers' => DB::table('users')->where('role', 'customer')->count(),
            'sellers' => DB::table('seller_profiles')->count(),
            'products' => DB::table('products')->count(),
            'payments' => DB::table('payments')->count(),
        ];
        $monthStart = now()->startOfMonth();
        $monthlyRevenue = DB::table('orders')
            ->where('status', 'delivered')
            ->where('placed_at', '>=', $monthStart)
            ->sum('grand_total');

        return view('admin.reports', compact('report', 'monthlyRevenue'));
    }

    public function export(Request $request)
    {
        $type = $request->query('type', 'orders');
        abort_unless(in_array($type, ['orders', 'users', 'products', 'payments', 'sellers'], true), 404);
        $filename = 'drazoe-' . $type . '-' . now()->format('Ymd-His') . '.csv';
        $query = match ($type) {
            'users' => DB::table('users')->select('id', 'full_name', 'email', 'role', 'status', 'created_at')->orderBy('id'),
            'products' => DB::table('products')->select('id', 'name', 'sku', 'price', 'stock_quantity', 'status', 'sales_count')->orderBy('id'),
            'payments' => DB::table('payments')->select('id', 'order_id', 'method', 'amount', 'currency', 'status', 'transaction_reference')->orderBy('id'),
            'sellers' => DB::table('seller_profiles as sp')->join('users as u', 'u.id', '=', 'sp.user_id')->select('sp.user_id', 'sp.shop_name', 'u.full_name', 'u.email', 'sp.status', 'sp.commission_rate')->orderBy('sp.user_id'),
            default => DB::table('orders as o')->join('users as u', 'u.id', '=', 'o.customer_id')->select('o.order_number', 'u.full_name as customer', 'o.status', 'o.payment_status', 'o.grand_total', 'o.placed_at')->orderBy('o.id'),
        };
        $headers = array_keys((array) $query->first()) ?: ['No records'];

        return response()->streamDownload(function () use ($query, $headers): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, $headers);
            foreach ($query->cursor() as $row) {
                fputcsv($output, array_map(fn ($value) => $this->spreadsheetSafe((string) ($value ?? '')), array_values((array) $row)));
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function marketingConfig(string $kind): array
    {
        $configs = [
            'coupons' => [
                'table' => 'coupons', 'title' => 'Coupon management', 'nav' => 'Coupons', 'description' => 'Create discounts with validity dates and usage limits.', 'search' => 'code',
                'columns' => ['Code', 'Discount', 'Minimum order', 'Usage', 'Valid until', 'Status'],
                'fields_for_list' => ['code', 'discount', 'minimum_order', 'usage', 'ends_at', 'active'],
                'fields' => fn ($item) => [
                    ['name' => 'code', 'label' => 'Coupon code', 'required' => true, 'value' => old('code', $item->code ?? '')],
                    ['name' => 'discount_type', 'label' => 'Discount type', 'type' => 'select', 'required' => true, 'value' => old('discount_type', $item->discount_type ?? 'percent'), 'options' => ['percent' => 'Percentage', 'fixed' => 'Fixed amount']],
                    ['name' => 'discount_value', 'label' => 'Discount value', 'type' => 'number', 'step' => '0.01', 'required' => true, 'value' => old('discount_value', $item->discount_value ?? '')],
                    ['name' => 'minimum_order', 'label' => 'Minimum order (₹)', 'type' => 'number', 'step' => '0.01', 'value' => old('minimum_order', $item->minimum_order ?? 0)],
                    ['name' => 'usage_limit', 'label' => 'Usage limit (leave blank for unlimited)', 'type' => 'number', 'value' => old('usage_limit', $item->usage_limit ?? '')],
                    ['name' => 'starts_at', 'label' => 'Starts at', 'type' => 'datetime-local', 'value' => old('starts_at', $this->datetimeLocal($item->starts_at ?? null))],
                    ['name' => 'ends_at', 'label' => 'Ends at', 'type' => 'datetime-local', 'value' => old('ends_at', $this->datetimeLocal($item->ends_at ?? null))],
                    ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'value' => old('is_active', $item ? (bool) $item->is_active : true)],
                ],
                'rules' => fn ($id = null) => [
                    'code' => ['required', 'alpha_dash:ascii', 'max:40', Rule::unique('coupons', 'code')->ignore($id)],
                    'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
                    'discount_value' => ['required', 'numeric', 'gt:0', 'max:1000000'],
                    'minimum_order' => ['nullable', 'numeric', 'min:0'],
                    'usage_limit' => ['nullable', 'integer', 'min:1'],
                    'starts_at' => ['nullable', 'date'],
                    'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'transform' => fn ($data, $request) => [
                    'code' => strtoupper(trim($data['code'])),
                    'discount_type' => $data['discount_type'],
                    'discount_value' => $data['discount_value'],
                    'minimum_order' => $data['minimum_order'] ?: 0,
                    'usage_limit' => $data['usage_limit'] ?: null,
                    'starts_at' => $data['starts_at'] ?: null,
                    'ends_at' => $data['ends_at'] ?: null,
                    'is_active' => $request->boolean('is_active'),
                ],
                'label' => fn ($values) => $values['code'],
            ],
            'campaigns' => [
                'table' => 'marketing_campaigns', 'title' => 'Campaign management', 'nav' => 'Campaigns', 'description' => 'Schedule discount offers, flash sales and promotional campaigns.', 'search' => 'name',
                'columns' => ['Campaign', 'Type', 'Discount', 'Starts', 'Ends', 'Status'],
                'fields_for_list' => ['name', 'campaign_type', 'discount_percentage', 'starts_at', 'ends_at', 'active'],
                'fields' => fn ($item) => [
                    ['name' => 'name', 'label' => 'Campaign name', 'required' => true, 'value' => old('name', $item->name ?? '')],
                    ['name' => 'campaign_type', 'label' => 'Campaign type', 'type' => 'select', 'required' => true, 'value' => old('campaign_type', $item->campaign_type ?? 'discount_offer'), 'options' => ['discount_offer' => 'Discount offer', 'flash_sale' => 'Flash sale', 'promotional' => 'Promotional campaign']],
                    ['name' => 'discount_percentage', 'label' => 'Discount (%)', 'type' => 'number', 'step' => '0.01', 'value' => old('discount_percentage', $item->discount_percentage ?? '')],
                    ['name' => 'starts_at', 'label' => 'Starts at', 'type' => 'datetime-local', 'value' => old('starts_at', $this->datetimeLocal($item->starts_at ?? null))],
                    ['name' => 'ends_at', 'label' => 'Ends at', 'type' => 'datetime-local', 'value' => old('ends_at', $this->datetimeLocal($item->ends_at ?? null))],
                    ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'value' => old('is_active', $item ? (bool) $item->is_active : true)],
                ],
                'rules' => [
                    'name' => ['required', 'string', 'max:150'],
                    'campaign_type' => ['required', Rule::in(['discount_offer', 'flash_sale', 'promotional'])],
                    'discount_percentage' => ['nullable', 'numeric', 'between:0,100'],
                    'starts_at' => ['nullable', 'date'],
                    'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'transform' => fn ($data, $request) => [
                    'name' => trim($data['name']),
                    'campaign_type' => $data['campaign_type'],
                    'discount_percentage' => $data['discount_percentage'] ?: null,
                    'starts_at' => $data['starts_at'] ?: null,
                    'ends_at' => $data['ends_at'] ?: null,
                    'is_active' => $request->boolean('is_active'),
                ],
                'label' => fn ($values) => $values['name'],
            ],
            'banners' => [
                'table' => 'banners', 'title' => 'Banner management', 'nav' => 'Banners', 'description' => 'Manage homepage and promotional banner images and destinations.', 'search' => 'title',
                'columns' => ['Title', 'Placement', 'Destination', 'Order', 'Status'],
                'fields_for_list' => ['title', 'placement', 'link_url', 'sort_order', 'active'],
                'fields' => fn ($item) => [
                    ['name' => 'title', 'label' => 'Banner title', 'required' => true, 'value' => old('title', $item->title ?? '')],
                    ['name' => 'image_path', 'label' => 'Image URL', 'required' => true, 'value' => old('image_path', $item->image_path ?? '')],
                    ['name' => 'link_url', 'label' => 'Destination URL', 'value' => old('link_url', $item->link_url ?? '')],
                    ['name' => 'placement', 'label' => 'Placement', 'type' => 'select', 'value' => old('placement', $item->placement ?? 'homepage'), 'options' => ['homepage' => 'Homepage', 'category' => 'Category', 'campaign' => 'Campaign']],
                    ['name' => 'sort_order', 'label' => 'Sort order', 'type' => 'number', 'value' => old('sort_order', $item->sort_order ?? 0)],
                    ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'value' => old('is_active', $item ? (bool) $item->is_active : true)],
                ],
                'rules' => [
                    'title' => ['required', 'string', 'max:180'],
                    'image_path' => ['required', 'url', 'max:500'],
                    'link_url' => ['nullable', 'url', 'max:500'],
                    'placement' => ['required', Rule::in(['homepage', 'category', 'campaign'])],
                    'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'transform' => fn ($data, $request) => [
                    'title' => trim($data['title']),
                    'image_path' => $data['image_path'],
                    'link_url' => $data['link_url'] ?: null,
                    'placement' => $data['placement'],
                    'sort_order' => $data['sort_order'],
                    'is_active' => $request->boolean('is_active'),
                ],
                'label' => fn ($values) => $values['title'],
            ],
        ];
        abort_unless(isset($configs[$kind]), 404);

        return $configs[$kind];
    }

    private function marketingFields(array $config, ?object $item): array
    {
        return $config['fields']($item);
    }

    private function marketingValidationRules(array $config, Request $request, ?int $itemId = null): array
    {
        $rules = is_callable($config['rules']) ? $config['rules']($itemId) : $config['rules'];
        if (isset($rules['discount_type'])) {
            $rules['discount_value'][] = function ($attribute, $value, $fail) use ($request): void {
                if ($request->input('discount_type') === 'percent' && (float) $value > 100) {
                    $fail('Percentage discounts cannot exceed 100%.');
                }
            };
        }

        return $rules;
    }

    private function marketingCell(object $item, string $key): string
    {
        return match ($key) {
            'discount' => ucfirst($item->discount_type) . ' ' . number_format((float) $item->discount_value, 2),
            'minimum_order' => '₹' . number_format((float) $item->minimum_order, 2),
            'usage' => $item->usage_count . ' / ' . ($item->usage_limit ?: '∞'),
            'discount_percentage' => $item->discount_percentage === null ? '—' : number_format((float) $item->discount_percentage, 2) . '%',
            'starts_at', 'ends_at' => $item->{$key} ? \Illuminate\Support\Carbon::parse($item->{$key})->format('M j, Y') : '—',
            'link_url' => $item->link_url ?: '—',
            'active' => $item->is_active ? 'Active' : 'Inactive',
            default => (string) ($item->{$key} ?? '—'),
        };
    }

    private function siteSettingDefinitions(): array
    {
        return [
            'site_name' => ['label' => 'Website name', 'default' => 'DRAZOE', 'max' => 120],
            'logo_url' => ['label' => 'Logo URL', 'default' => '', 'max' => 500],
            'homepage_heading' => ['label' => 'Homepage heading', 'default' => 'Everyday style. Extraordinary prices.', 'max' => 250],
            'homepage_subheading' => ['label' => 'Homepage description', 'default' => 'Fresh finds for your wardrobe, your home and everything in between.', 'type' => 'textarea', 'max' => 1000],
            'about_us' => ['label' => 'About us', 'default' => '', 'type' => 'textarea', 'max' => 5000],
            'contact_email' => ['label' => 'Contact email', 'default' => '', 'max' => 190],
            'contact_phone' => ['label' => 'Contact phone', 'default' => '', 'max' => 30],
            'privacy_policy' => ['label' => 'Privacy policy', 'default' => '', 'type' => 'textarea', 'max' => 10000],
            'terms_conditions' => ['label' => 'Terms & conditions', 'default' => '', 'type' => 'textarea', 'max' => 10000],
            'footer_text' => ['label' => 'Footer text', 'default' => 'Good finds. Great prices. Delivered with care.', 'type' => 'textarea', 'max' => 1000],
            'email_notifications' => ['label' => 'Email notifications enabled (yes/no)', 'default' => 'yes', 'max' => 3],
        ];
    }

    private function datetimeLocal(?string $value): string
    {
        return $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '';
    }

    private function spreadsheetSafe(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/', $value) === 1 ? "'" . $value : $value;
    }

    private function log(Request $request, string $eventKey, string $description): void
    {
        DB::table('admin_activity_logs')->insert([
            'admin_id' => $request->session()->get('user_id'),
            'event_key' => $eventKey,
            'description' => Str::limit($description, 500, ''),
            'created_at' => now(),
        ]);
    }
}
