/**
 * Thrown when a yande.re request or response cannot be handled.
 */
export class YandeError extends Error {
    readonly statusCode?: number;

    constructor(message: string, statusCode?: number) {
        super(message);
        this.name = 'YandeError';
        this.statusCode = statusCode;
    }
}