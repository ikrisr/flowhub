/*
 * Datos conocidos que puede traer el input de un disparador, por
 * proveedor. Se usan tanto para armar el  "Filtrar cuándo
 * continuar" (ConditionsForm.vue) como para los checkboxes de
 * "insertar dato del disparador" en las acciones (ActionsForm.vue).
 *
 * El "value" es la misma ruta con notación de puntos que usa
 * ConditionEvaluator/TemplateResolver sobre el input del disparador
 * (p. ej. "issue.title" -> se resuelve en texto como
 * "{{trigger.issue.title}}").
 */
const FIELDS_BY_PROVIDER = {
    github: [
        {
            value: 'issue.number',
            label: 'Número del issue',
        },
        {
            value: 'issue.title',
            label: 'Título del issue',
        },
        {
            value: 'issue.body',
            label: 'Descripción del issue',
        },
        {
            value: 'sender.login',
            label: 'Usuario que abrió el issue',
        },
        {
            value: 'repository.full_name',
            label: 'Repositorio',
        },
    ],
};

export const availableTriggerFields = (trigger) => {
    if (trigger?.type !== 'webhook') {
        return [];
    }

    return FIELDS_BY_PROVIDER[trigger.provider] ?? [];
};
