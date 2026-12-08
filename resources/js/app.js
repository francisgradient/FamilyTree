import treeCanvas from './tree-canvas';

// Livewire ships Alpine; register components before it starts.
document.addEventListener('alpine:init', () => {
  window.Alpine.data('treeCanvas', treeCanvas);
});
