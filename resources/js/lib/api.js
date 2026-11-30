const BASE_URL = (import.meta.env.VITE_API_BASE_URL || '/api/v1').replace(/\/+$/, '');

export class ApiError extends Error {
  constructor(message, { status = 0, errors = null, data = null } = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
    this.data = data;
  }
}

function bangunUrl(path, params) {
  const bersih = String(path || '').startsWith('/') ? String(path) : `/${String(path || '')}`;
  const url = `${BASE_URL}${bersih}`;

  if (!params || typeof params !== 'object') return url;

  const query = new URLSearchParams();
  Object.entries(params).forEach(([key, val]) => {
    if (val !== undefined && val !== null && val !== '') {
      query.append(key, String(val));
    }
  });

  const qs = query.toString();
  return qs ? `${url}?${qs}` : url;
}

function bacaXsrfToken() {
  if (typeof document === 'undefined' || !document.cookie) return null;
  const match = document.cookie
    .split('; ')
    .find((row) => row.startsWith('XSRF-TOKEN='));
  if (!match) return null;
  try {
    return decodeURIComponent(match.split('=').slice(1).join('='));
  } catch {
    return null;
  }
}

async function parseRespon(res) {
  const text = await res.text();
  if (!text) return null;
  try {
    return JSON.parse(text);
  } catch {
    return { message: text };
  }
}

async function kirim(method, path, { params, body, formData } = {}) {
  const isFormData = formData instanceof FormData || body instanceof FormData;
  const payloadBody = isFormData
    ? (formData instanceof FormData ? formData : body)
    : body !== undefined && body !== null
      ? (typeof body === 'string' ? body : JSON.stringify(body))
      : undefined;

  const headers = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  };

  if (!isFormData && payloadBody !== undefined) {
    headers['Content-Type'] = 'application/json';
  }

  const xsrf = bacaXsrfToken();
  if (xsrf) {
    headers['X-XSRF-TOKEN'] = xsrf;
  }

  const res = await fetch(bangunUrl(path, params), {
    method: String(method || 'GET').toUpperCase(),
    headers,
    body: payloadBody,
    credentials: 'include',
  });

  const data = await parseRespon(res);

  if (!res.ok) {
    throw new ApiError(
      data?.message || data?.error || `Permintaan gagal dengan status ${res.status}.`,
      {
        status: res.status,
        errors: data?.errors || null,
        data,
      }
    );
  }

  return data;
}

export const api = {
  get(path, params) {
    return kirim('GET', path, { params });
  },
  post(path, bodyOrFormData, extra = {}) {
    if (bodyOrFormData instanceof FormData) {
      return kirim('POST', path, { ...extra, formData: bodyOrFormData });
    }
    return kirim('POST', path, { ...extra, body: bodyOrFormData });
  },
  put(path, bodyOrFormData, extra = {}) {
    if (bodyOrFormData instanceof FormData) {
      return kirim('PUT', path, { ...extra, formData: bodyOrFormData });
    }
    return kirim('PUT', path, { ...extra, body: bodyOrFormData });
  },
  patch(path, bodyOrFormData, extra = {}) {
    if (bodyOrFormData instanceof FormData) {
      return kirim('PATCH', path, { ...extra, formData: bodyOrFormData });
    }
    return kirim('PATCH', path, { ...extra, body: bodyOrFormData });
  },
  delete(path, params) {
    return kirim('DELETE', path, { params });
  },
};

export default api;