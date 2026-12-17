<x-layouts::app title="Importer un document">
    <div class="mx-auto max-w-2xl space-y-6">
        <flux:heading size="xl" level="1">Importer un document</flux:heading>
        <form method="POST" enctype="multipart/form-data" action="{{ route('documents.store') }}" class="space-y-5">
            @csrf
            <flux:input name="title" label="Titre du document" :value="old('title')" maxlength="255" required autofocus />
            <flux:input name="category" label="Catégorie" :value="old('category')" list="categories" placeholder="Choisir ou saisir une catégorie" maxlength="100" required />
            <datalist id="categories">
                @foreach ($categories as $category)
                    <option value="{{ $category }}"></option>
                @endforeach
            </datalist>
            <flux:field>
                <flux:label>Fichier</flux:label>
                <flux:input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx" required />
                <flux:description>PDF, JPEG, PNG, DOCX ou XLSX · 10 Mo maximum</flux:description>
                <flux:error name="file" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <flux:button :href="route('documents.index')" wire:navigate>Annuler</flux:button>
                <flux:button type="submit" variant="primary" icon="arrow-up-tray">Importer</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
