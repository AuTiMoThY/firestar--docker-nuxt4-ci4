export interface HistoryForm {
    year: number;
    content: string;
    image: string;
    status: number;
}

export interface HistoryFormErrors {
    year: string | boolean;
    content: string | boolean;
    image: string | boolean;
    status: string | boolean;
}