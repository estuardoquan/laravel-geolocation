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
    place_id: string;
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
    place_id: string;
}

export interface AddressTab {
    label: string;
    icon?: Component;
    disabled?: boolean;
}
