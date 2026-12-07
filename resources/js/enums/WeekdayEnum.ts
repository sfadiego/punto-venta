// Día de la semana ISO-8601 (1 = lunes … 7 = domingo). Refleja app/Enums/WeekdayEnum.php.
export enum WeekdayEnum {
    Monday = 1,
    Tuesday = 2,
    Wednesday = 3,
    Thursday = 4,
    Friday = 5,
    Saturday = 6,
    Sunday = 7,
}

export const WEEKDAY_LABELS: Record<WeekdayEnum, string> = {
    [WeekdayEnum.Monday]: "Lunes",
    [WeekdayEnum.Tuesday]: "Martes",
    [WeekdayEnum.Wednesday]: "Miércoles",
    [WeekdayEnum.Thursday]: "Jueves",
    [WeekdayEnum.Friday]: "Viernes",
    [WeekdayEnum.Saturday]: "Sábado",
    [WeekdayEnum.Sunday]: "Domingo",
};

export const WEEKDAY_SHORT_LABELS: Record<WeekdayEnum, string> = {
    [WeekdayEnum.Monday]: "Lun",
    [WeekdayEnum.Tuesday]: "Mar",
    [WeekdayEnum.Wednesday]: "Mié",
    [WeekdayEnum.Thursday]: "Jue",
    [WeekdayEnum.Friday]: "Vie",
    [WeekdayEnum.Saturday]: "Sáb",
    [WeekdayEnum.Sunday]: "Dom",
};
