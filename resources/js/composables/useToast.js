import { reactive } from 'vue';

const state = reactive({
    items: [],
});

let counter = 0;

export function useToast() {
    function push({ type = 'success', title = '', message = '', duration = 4000 }) {
        if (!message) return;

        const id = ++counter;
        state.items.push({
            id,
            type,
            title,
            message,
        });

        if (duration > 0) {
            setTimeout(() => {
                dismiss(id);
            }, duration);
        }
    }

    function success(message, title = 'Berhasil') {
        push({ type: 'success', title, message });
    }

    function error(message, title = 'Terjadi Kesalahan') {
        push({ type: 'error', title, message, duration: 5500 });
    }

    function info(message, title = 'Informasi') {
        push({ type: 'info', title, message });
    }

    function dismiss(id) {
        const index = state.items.findIndex((item) => item.id === id);
        if (index !== -1) {
            state.items.splice(index, 1);
        }
    }

    return {
        toasts: state.items,
        push,
        success,
        error,
        info,
        dismiss,
    };
}
