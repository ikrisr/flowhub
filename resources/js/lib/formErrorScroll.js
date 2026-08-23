/*
 * Cuando el backend rechaza el formulario de una automatización (faltan
 * datos), Inertia deja los errores en form.errors pero la página se
 * queda donde estaba — si el problema está en un paso de más arriba
 * (por ejemplo, el disparador), el usuario ve el botón "Guardar" sin
 * ningún error visible y no entiende qué pasó.
 *
 * Esto ubica a qué sección pertenece el primer error (según el orden
 * en que Laravel validó los campos) y hace scroll hasta ahí. Los
 * mensajes de error de cada campo, dentro de esa sección, ya se
 * muestran igual que siempre.
 */
const SECTION_BY_PREFIX = [
    { prefix: 'trigger.', id: 'section-trigger' },
    { prefix: 'conditions.', id: 'section-conditions' },
    { prefix: 'actions.', id: 'section-actions' },
];

const sectionIdFor = (errorKey) => {
    const match = SECTION_BY_PREFIX.find(({ prefix }) =>
        errorKey.startsWith(prefix)
    );

    if (match) {
        return match.id;
    }

    if (['name', 'description', 'is_active'].includes(errorKey)) {
        return 'section-basic';
    }

    return null;
};

export const scrollToFirstError = (errors) => {
    const firstKey = Object.keys(errors)[0];

    if (!firstKey) {
        return;
    }

    const sectionId = sectionIdFor(firstKey);
    const element = sectionId && document.getElementById(sectionId);

    if (!element) {
        return;
    }

    element.scrollIntoView({ behavior: 'smooth', block: 'start' });
};
