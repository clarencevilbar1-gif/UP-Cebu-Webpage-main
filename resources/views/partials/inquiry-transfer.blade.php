<details class="text-sm">
    <summary class="cursor-pointer font-semibold text-maroon-base">{{ $inquiry->owner_id ? 'Transfer conversation' : 'Assign conversation' }}</summary>
    <form method="post" action="{{ route('admin.conversation.coordinate', $inquiry) }}" class="mt-2 flex flex-wrap gap-2">
        @csrf
        @if($reserved)<p>Transferring ownership also releases your reservation.</p>@endif
        <input type="hidden" name="previous_owner" value="{{ $inquiry->owner_id ?? 0 }}">
        <select name="recipient" aria-label="New conversation owner" required class="rounded border p-2">
            <option value="">Choose a new owner</option>
            @foreach($handlers as $handler)
                <option value="{{ $handler->id }}">{{ $handler->full_name }} · {{ ucfirst($handler->role) }}</option>
            @endforeach
        </select>
        <button name="operation" value="transfer" class="inquiry-action">Assign owner</button>
    </form>
</details>
