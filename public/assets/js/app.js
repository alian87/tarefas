document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('board')) {
        ProjectPanel.init();
        TaskModal.init();
        ColumnModal.init({ onSaved: () => Kanban.load() });
        Kanban.init();
    }
});
