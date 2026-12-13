<?php

declare(strict_types=1);

?>
<div class="d-flex gap-2">
    <a href="{{ route('admin.'.$resource.'.edit', $entry) }}" class="btn btn-sm btn-outline-primary">Edit</a>
    <form method="post" action="{{ route('admin.'.$resource.'.destroy', $entry) }}" data-confirm="Delete {{ $entry->name }}?">
        @csrf
        @method('DELETE')
        <button class="btn btn-sm btn-outline-danger">Delete</button>
    </form>
</div>
