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
    map_id: Key | null;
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

/**
 * A Google place (table "maps"): place_id is Google's ID, place_hash its sha256.
 */
export interface Map {
    id: Key;
    place_id: string;
    place_hash: string;
}
