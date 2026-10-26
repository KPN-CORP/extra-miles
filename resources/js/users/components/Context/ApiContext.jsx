import React, { createContext, useContext } from "react";

// Create a Context
const ApiContext = createContext();

// API is served from the same host as the app. Resolved at runtime (not via
// VITE_API_URL) because one committed build is deployed to every environment.
export const API_URL = window.location.origin;

// Provide the API URL to the entire app
export function ApiProvider({ children }) {
  const apiUrl = API_URL;
  return <ApiContext.Provider value={apiUrl}>{children}</ApiContext.Provider>;
}

// Custom hook to access the API URL
export function useApiUrl() {
  return useContext(ApiContext);
}