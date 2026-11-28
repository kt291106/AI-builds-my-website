<div class="grid gap-2 rounded-lg border border-slate-200 p-3 sm:grid-cols-6">
    <input class="field sm:col-span-3" name="content[services][items][{{ $i }}][name]" placeholder="Name" maxlength="100" value="{{ $item['name'] ?? '' }}">
    <input class="field sm:col-span-2" name="content[services][items][{{ $i }}][price]" placeholder="Price (optional)" maxlength="40" value="{{ $item['price'] ?? '' }}">
    <label class="flex items-center gap-1 text-xs text-slate-500"><input type="checkbox" name="content[services][items][{{ $i }}][remove]" value="1"> Remove</label>
    <textarea class="field sm:col-span-6" name="content[services][items][{{ $i }}][description]" rows="2" placeholder="Short description" maxlength="300">{{ $item['description'] ?? '' }}</textarea>
</div>
