export interface CaseMsg {
    status: number;
    reply: string;
}

export interface CaseMsgErrors {
    status: boolean | string;
    reply: boolean | string;
}
