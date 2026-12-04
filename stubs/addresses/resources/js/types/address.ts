import type { Component } from 'vue';

export type Key = number | string;

export interface Address {
    id: Key;
    line_1: string;
    line_2: string | null;
    city: string;
    state: string;
    country: string;
    zipcode: string | null;
}

/**
 * Address fields filled from a Google Maps place.
 */
export interface AddressDraft {
    line_1: string;
    line_2: string;
    city: string;
    state: string;
    country: string;
    zipcode: string;
}

export interface AddressTab {
    label: string;
    icon?: Component;
    disabled?: boolean;
}
