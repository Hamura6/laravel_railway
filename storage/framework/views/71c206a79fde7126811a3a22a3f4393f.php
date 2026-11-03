<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'name' => 'name',
    'title' => 'Nombre',
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'name' => 'name',
    'title' => 'Nombre',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div class="input-group">
    <label class="input-group-text" for="inputGroupSelect01"><?php echo e($title); ?></label>
    <select class="form-select" id="inputGroupSelect01" wire:model.live="<?php echo e($name); ?>">
        <option value="" disabled>Seleccione</option>
        <?php echo e($slot); ?>

    </select>
</div>
<?php /**PATH D:\laravel_railway-master\resources\views/components/selected-live.blade.php ENDPATH**/ ?>