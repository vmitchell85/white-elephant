{{-- The "Ask a question" dialog: the question, then answers added one at a time. Uses the host panel's $modal, $label, $field, $chunky, $gold, $red, and $poll. --}}
<dialog id="ask-question" class="{{ $modal }}">
    <form method="POST" action="{{ route('host.poll.store') }}">
        @csrf
        <h2 class="font-display text-3xl">Ask a question</h2>
        <label class="mt-4 block">
            <span class="{{ $label }}">Question</span>
            <input name="question" value="{{ old('question') }}" required maxlength="120" autofocus placeholder="Should we show everyone's numbers?" class="{{ $field }} mt-1.5">
        </label>

        <div class="{{ $label }} mt-4">Answers</div>
        <ol class="mt-1.5 space-y-2" data-answer-list data-initial="{{ json_encode(array_values(old('options', ['Yes', 'No']))) }}"></ol>
        <div class="mt-2 flex gap-2" data-answer-adder>
            <input maxlength="60" placeholder="Type another answer" class="{{ $field }} min-w-0 flex-1" aria-label="New answer" data-new-answer>
            <button type="button" class="{{ $chunky }} {{ $gold }} whitespace-nowrap py-1" data-add-answer>+ Add</button>
        </div>
        <p class="mt-2 text-xs font-medium">2 to 6 answers. Guests answer on their phones, and results stay off the TV until you show them.@if ($poll) Asking replaces the current question.@endif</p>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="rounded-xl px-4 py-1.5 font-semibold hover:bg-pine-950/10" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="{{ $chunky }} {{ $red }}">Ask</button>
        </div>
    </form>

    <template>
        <li class="flex items-center gap-2">
            <input name="options[]" maxlength="60" required class="{{ $field }} min-w-0 flex-1" aria-label="Answer">
            <button type="button" class="rounded-lg px-2.5 py-1 font-bold text-cranberry-600 hover:bg-cranberry-500/10" aria-label="Remove this answer" data-remove-answer>✕</button>
        </li>
    </template>
</dialog>

@push('scripts')
<script type="module">
    const dialog = document.getElementById('ask-question');
    const form = dialog.querySelector('form');
    const list = dialog.querySelector('[data-answer-list]');
    const adder = dialog.querySelector('[data-answer-adder]');
    const newAnswer = dialog.querySelector('[data-new-answer]');
    const maxAnswers = 6;

    const refresh = () => (adder.hidden = list.children.length >= maxAnswers);
    const addAnswer = (text) => {
        const row = dialog.querySelector('template').content.firstElementChild.cloneNode(true);
        row.querySelector('input').value = text;
        list.append(row);
        refresh();
    };
    const addTyped = () => {
        const text = newAnswer.value.trim();
        if (text && list.children.length < maxAnswers) {
            addAnswer(text);
            newAnswer.value = '';
        }
        newAnswer.setCustomValidity('');
        newAnswer.focus();
    };

    JSON.parse(list.dataset.initial).forEach(addAnswer);
    dialog.querySelector('[data-add-answer]').addEventListener('click', addTyped);
    newAnswer.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            addTyped();
        }
    });
    list.addEventListener('click', (event) => {
        event.target.closest('[data-remove-answer]')?.closest('li').remove();
        refresh();
    });

    // An answer still in the box counts, and a question needs at least two.
    form.addEventListener('submit', (event) => {
        if (newAnswer.value.trim()) addTyped();
        if (list.children.length < 2) {
            event.preventDefault();
            newAnswer.setCustomValidity('Add at least two answers.');
            newAnswer.reportValidity();
        }
    });
</script>
@endpush
