/*
 * Traduce entre la expresión cron que guarda el backend
 * (trigger.config.cron_expression) y las dos formas en que el
 * usuario arma un "Horario personalizado" en FlowHub: elegir
 * días + hora, o elegir una de las programaciones frecuentes.
 *
 * Se usa tanto en el formulario (TriggerForm.vue) como en la
 * vista de detalle de la automatización (Show.vue), para que
 * el usuario nunca tenga que leer ni escribir cron.
 */

export const WEEKDAYS = [
    { value: 1, label: 'Lun' },
    { value: 2, label: 'Mar' },
    { value: 3, label: 'Mié' },
    { value: 4, label: 'Jue' },
    { value: 5, label: 'Vie' },
    { value: 6, label: 'Sáb' },
    { value: 0, label: 'Dom' },
];

export const DAY_NAMES = {
    0: 'domingo',
    1: 'lunes',
    2: 'martes',
    3: 'miércoles',
    4: 'jueves',
    5: 'viernes',
    6: 'sábado',
};

export const CUSTOM_SCHEDULE_PRESETS = [
    {
        key: 'every_15_min',
        label: 'Cada 15 minutos',
        cron: '*/15 * * * *',
        description: 'cada 15 minutos',
    },
    {
        key: 'every_30_min',
        label: 'Cada 30 minutos',
        cron: '*/30 * * * *',
        description: 'cada 30 minutos',
    },
    {
        key: 'weekdays_9am',
        label: 'Entre semana, 9:00 a. m.',
        cron: '0 9 * * 1-5',
        description: 'de lunes a viernes a las 9:00 a. m.',
    },
    {
        key: 'weekends_10am',
        label: 'Fines de semana, 10:00 a. m.',
        cron: '0 10 * * 0,6',
        description: 'los sábados y domingos a las 10:00 a. m.',
    },
    {
        key: 'monthly_1st_8am',
        label: 'El día 1 de cada mes, 8:00 a. m.',
        cron: '0 8 1 * *',
        description: 'el día 1 de cada mes a las 8:00 a. m.',
    },
];

export const pad2 = (value) => String(value).padStart(2, '0');

export const buildWeeklyCron = (days, time) => {
    if (!days.length || !time) {
        return '';
    }

    const [hour, minute] = time.split(':');

    return `${parseInt(minute, 10)} ${parseInt(hour, 10)} * * ${days.join(',')}`;
};

export const parseWeeklyCron = (expression) => {
    const match = (expression ?? '').match(
        /^(\d{1,2})\s+(\d{1,2})\s+\*\s+\*\s+([0-6](?:,[0-6])*)$/
    );

    if (!match) {
        return null;
    }

    const [, minute, hour, days] = match;

    return {
        time: `${pad2(hour)}:${pad2(minute)}`,
        days: days.split(',').map(Number),
    };
};

export const joinSpanishList = (items) => {
    if (items.length <= 1) {
        return items.join('');
    }

    return `${items.slice(0, -1).join(', ')} y ${items[items.length - 1]}`;
};

export const describeWeeklySchedule = (days, time) => {
    if (!days.length || !time) {
        return null;
    }

    const orderedNames = WEEKDAYS.filter((day) =>
        days.includes(day.value)
    ).map((day) => DAY_NAMES[day.value]);

    const article = orderedNames.length === 1 ? 'el' : 'los';

    return `${article} ${joinSpanishList(orderedNames)} a las ${time}`;
};

export const findSchedulePreset = (expression) =>
    CUSTOM_SCHEDULE_PRESETS.find(
        (preset) => preset.cron === expression
    );

/*
 * "M H * * *": todos los días a una hora fija (sin restricción de
 * día de semana ni de mes) -lo que arma, por ejemplo, quien prueba
 * la automatización eligiendo "una hora específica" sin días-.
 */
const describeDailyCron = (expression) => {
    const match = (expression ?? '').match(
        /^(\d{1,2})\s+(\d{1,2})\s+\*\s+\*\s+\*$/
    );

    if (!match) {
        return null;
    }

    const [, minute, hour] = match;

    return `todos los días a las ${pad2(hour)}:${pad2(minute)}`;
};

/*
 * "M H D * *": un día fijo del mes a una hora fija.
 */
const describeMonthlyCron = (expression) => {
    const match = (expression ?? '').match(
        /^(\d{1,2})\s+(\d{1,2})\s+(\d{1,2})\s+\*\s+\*$/
    );

    if (!match) {
        return null;
    }

    const [, minute, hour, day] = match;

    return `el día ${parseInt(day, 10)} de cada mes a las ${pad2(hour)}:${pad2(minute)}`;
};

/*
 * Cron con paso de minutos (asterisco-barra-N en el campo de
 * minutos, resto en asterisco): cada N minutos.
 */
const describeIntervalCron = (expression) => {
    const match = (expression ?? '').match(/^\*\/(\d{1,3})\s+\*\s+\*\s+\*\s+\*$/);

    if (!match) {
        return null;
    }

    return `cada ${parseInt(match[1], 10)} minutos`;
};

/*
 * Describe en español cualquier cron que haya quedado guardado
 * en trigger.config.cron_expression, sin importar si vino del
 * selector de días+hora, de una programación frecuente, o fue
 * escrito a mano. Si no reconoce el patrón, igual muestra la
 * expresión tal cual -nunca deja al usuario sin ver qué horario
 * quedó configurado-.
 */
export const describeCustomSchedule = (expression) => {
    if (!expression) {
        return null;
    }

    const parsedWeekly = parseWeeklyCron(expression);

    if (parsedWeekly) {
        return describeWeeklySchedule(
            parsedWeekly.days,
            parsedWeekly.time
        );
    }

    return (
        findSchedulePreset(expression)?.description ??
        describeIntervalCron(expression) ??
        describeDailyCron(expression) ??
        describeMonthlyCron(expression) ??
        `según esta programación: "${expression}"`
    );
};
